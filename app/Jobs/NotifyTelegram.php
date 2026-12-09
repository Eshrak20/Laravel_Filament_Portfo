<?php

namespace App\Jobs;

use App\Models\TelegramSetting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NotifyTelegram implements ShouldQueue
{
    use Queueable;

    public int $tries = 8;

    public function backoff(): array
    {
        return [10, 30, 60, 300, 900];
    }

    public function __construct(public int $messageId) {}

    public function handle(): void
    {
        $message = DB::table('chat_messages')->find($this->messageId);
        if (! $message || $message->notification) {
            return;
        }
        $settings = TelegramSetting::findOrFail(1)->credentials;
        try {
            $result = Http::timeout(8)->post('https://api.telegram.org/bot'.$settings['token'].'/sendMessage', [
                'chat_id' => $settings['chat'], 'text' => "Website visitor ({$message->chat_id}):\n".$message->text,
            ]);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            throw new RuntimeException('Telegram connection unavailable');
        }
        $id = $result->json('result.message_id');
        if (! $result->successful() || ! $result->json('ok') || ! is_int($id)) {
            throw new RuntimeException('Telegram notification failed');
        }
        DB::table('chat_messages')->where('id', $message->id)->update(['notification' => explode(':', $settings['token'])[0].':'.$settings['chat'].':'.$id]);
    }
}
