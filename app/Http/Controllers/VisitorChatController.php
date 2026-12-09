<?php

namespace App\Http\Controllers;

use App\Jobs\NotifyTelegram;
use App\Models\TelegramSetting;
use App\Support\PortfolioAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VisitorChatController extends Controller
{
    private function conversation(Request $request, string $id)
    {
        return DB::table('visitor_chats')->where('id', $id)->where('token_hash', hash('sha256', $request->bearerToken() ?? ''));
    }

    private function append(string $id, string $sender, string $text): int
    {
        return DB::table('chat_messages')->insertGetId(['chat_id' => $id, 'sender' => $sender, 'text' => $text, 'created_at' => now()]);
    }

    public function send(Request $request, PortfolioAnswer $assistant, ?string $id = null)
    {
        $text = $request->validate(['text' => 'required|string|max:2000'])['text'];

        return DB::transaction(function () use ($request, $assistant, $id, $text) {
            $data = [];
            if (! $id) {
                $id = (string) Str::uuid();
                $data['token'] = bin2hex(random_bytes(32));
                DB::table('visitor_chats')->insert(['id' => $id, 'token_hash' => hash('sha256', $data['token'])]);
                $human = false;
            } else {
                $human = $this->conversation($request, $id)->lockForUpdate()->firstOrFail()->human;
            }
            $message = $this->append($id, 'visitor', $text);
            if (! $human) {
                $this->append($id, 'assistant', $assistant->answer($text));
            }
            NotifyTelegram::dispatch($message);

            return response()->json(['success' => true, 'data' => $data + ['conversation_id' => $id, 'message_id' => $message]], 201)->header('Cache-Control', 'no-store');
        });
    }

    public function poll(Request $request, string $id)
    {
        $request->validate(['after' => 'sometimes|integer|min:0']);
        $this->conversation($request, $id)->firstOrFail();
        $rows = DB::table('chat_messages')->where('chat_id', $id)->where('id', '>', $request->integer('after'))->orderBy('id')->limit(100)->get(['id', 'sender', 'text']);

        return response()->json(['success' => true, 'data' => $rows, 'next_cursor' => $rows->last()->id ?? $request->integer('after')])->header('Cache-Control', 'no-store');
    }

    public function webhook(Request $request)
    {
        $s = TelegramSetting::find(1)?->credentials;
        $secret = is_array($s) ? ($s['secret'] ?? null) : null;
        $chat = is_array($s) ? ($s['chat'] ?? null) : null;
        $owner = is_array($s) ? ($s['owner'] ?? null) : null;
        $token = is_array($s) ? ($s['token'] ?? null) : null;
        abort_unless(
            is_string($secret)
            && $secret !== ''
            && hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')),
            403,
        );

        $m = $request->input('message', []);
        $m = is_array($m) ? $m : [];
        $telegramChat = is_array($m['chat'] ?? null) ? $m['chat'] : [];
        $telegramFrom = is_array($m['from'] ?? null) ? $m['from'] : [];
        $telegramReply = is_array($m['reply_to_message'] ?? null) ? $m['reply_to_message'] : [];
        $text = $m['text'] ?? null;
        $replyId = $telegramReply['message_id'] ?? null;
        $updateId = $request->input('update_id');
        if (is_string($token) && str_contains($token, ':')) {
            $bot = explode(':', $token, 2)[0];
        } else {
            $bot = null;
        }

        if (
            is_string($chat)
            && is_string($owner)
            && ctype_digit($chat)
            && ctype_digit($owner)
            && $chat !== '0'
            && $owner !== '0'
            && is_string($bot)
            && ctype_digit($bot)
            && ($telegramChat['type'] ?? null) === 'private'
            && (string) ($telegramChat['id'] ?? '') === $chat
            && (string) ($telegramFrom['id'] ?? '') === $owner
            && is_string($text)
            && trim($text) !== ''
            && is_int($replyId)
            && $replyId > 0
            && is_int($updateId)
        ) {
            $key = $bot.':'.$chat.':'.$replyId;
            DB::transaction(function () use ($key, $bot, $request, $text) {
                $id = DB::table('chat_messages')->where('notification', $key)->value('chat_id');
                if (! $id) {
                    return;
                }
                DB::table('visitor_chats')->where('id', $id)->lockForUpdate()->firstOrFail();
                if (! DB::table('chat_updates')->insertOrIgnore(['key' => $bot.':'.$request->input('update_id')])) {
                    return;
                }
                $resume = trim($text) === '/resume';
                DB::table('visitor_chats')->where('id', $id)->update(['human' => ! $resume]);
                if (! $resume) {
                    $this->append($id, 'owner', $text);
                }
            });
        }

        return response()->noContent();
    }
}
