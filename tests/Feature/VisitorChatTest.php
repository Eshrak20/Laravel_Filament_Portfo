<?php

namespace Tests\Feature;

use App\Jobs\NotifyTelegram;
use App\Models\TelegramSetting;
use App\Support\PortfolioAnswer;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VisitorChatTest extends TestCase
{
    private string $base = '/api/chat/conversations';

    protected function setUp(): void
    {
        parent::setUp();
        (require database_path('migrations/2026_12_09_000003_create_visitor_chat.php'))->up();
        TelegramSetting::create(['id' => 1, 'credentials' => ['token' => '1:fake', 'chat' => '23', 'owner' => '23', 'secret' => 'fake']]);
        $this->mock(PortfolioAnswer::class)->shouldReceive('answer')->andReturn('Excerpt');
    }

    private function reply(int $update, int $notification, string $text)
    {
        return $this->postJson('/api/chat/telegram', ['update_id' => $update, 'message' => ['text' => $text, 'chat' => ['type' => 'private', 'id' => 23], 'from' => ['id' => 23], 'reply_to_message' => ['message_id' => $notification]]], ['X-Telegram-Bot-Api-Secret-Token' => 'fake'])->assertNoContent();
    }

    public function test_two_visitors_takeover_and_resume(): void
    {
        $sequence = Http::sequence();
        foreach (range(1, 5) as $id) {
            $sequence->push(['ok' => true, 'result' => ['message_id' => $id]]);
        }
        Http::fake(['*' => $sequence]);
        $start = fn () => $this->postJson($this->base, ['text' => 'Hello'])->assertCreated()->json('data');
        $a = $start();
        $b = $start();
        $path = fn ($v) => $this->base.'/'.$v['conversation_id'].'/messages';
        $auth = fn ($v) => ['Authorization' => 'Bearer '.$v['token']];
        $this->getJson($path($a), $auth($b))->assertNotFound();
        $this->reply(10, 1, 'Older visitor');
        $this->reply(10, 1, 'Older visitor');
        foreach ([$a, $b] as $v) {
            $this->postJson($path($v), ['text' => 'Next'], $auth($v))->assertCreated();
        }
        $this->getJson($path($a), $auth($a))->assertJsonCount(4, 'data')->assertJsonPath('data.2.text', 'Older visitor')->assertJsonPath('data.3.sender', 'visitor');
        $this->getJson($path($b), $auth($b))->assertJsonCount(4, 'data')->assertJsonPath('data.3.sender', 'assistant');
        $this->reply(11, 1, '/resume');
        $this->postJson($path($a), ['text' => 'Again'], $auth($a))->assertCreated();
        $this->getJson($path($a), $auth($a))->assertJsonCount(6, 'data')->assertJsonPath('data.5.sender', 'assistant');
        Http::assertSentCount(5);
    }

    public function test_notification_failure_preserves_message_for_retry(): void
    {
        (require database_path('migrations/0001_01_01_000002_create_jobs_table.php'))->up();
        config(['queue.default' => 'database']);
        Http::fake(['*' => Http::sequence()->push([], 503)->push(['ok' => true, 'result' => ['message_id' => 42]])]);
        $data = $this->postJson($this->base, ['text' => 'Hello'])->assertCreated()->json('data');
        $this->assertDatabaseCount('jobs', 1);
        $job = new NotifyTelegram($data['message_id']);
        try {
            $job->handle();
            $this->fail('Expected delivery failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Telegram notification failed', $e->getMessage());
        }
        $this->assertDatabaseHas('chat_messages', ['text' => 'Hello', 'notification' => null]);
        $job->handle();
        $this->assertDatabaseHas('chat_messages',['text' => 'Hello', 'notification' => '1:23:42']);
    }
}
