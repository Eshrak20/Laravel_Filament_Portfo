<?php

namespace App\Filament\Pages;

use App\Models\TelegramSetting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class TelegramSettings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected string $view = 'filament.pages.telegram-settings';

    public string $token = '';

    public string $secret = '';

    public string $chat = '';

    public string $owner = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public function mount(): void
    {
        $settings = TelegramSetting::find(1)?->credentials;
        $this->chat = $settings['chat'] ?? '';
        $this->owner = $settings['owner'] ?? '';
    }

    public function testConnection(): void
    {
        abort_unless(static::canAccess(), 403);
        $credentials = TelegramSetting::find(1)?->credentials;
        if (! $credentials) {
            Notification::make()->title('Save your Telegram settings first')->warning()->send();
            return;
        }

        try {
            $response = Http::timeout(8)->post('https://api.telegram.org/bot'.$credentials['token'].'/sendMessage', [
                'chat_id' => $credentials['chat'],
                'text' => 'Connection test from your portfolio. Visitor notifications will arrive in this chat.',
            ]);
        } catch (ConnectionException) {
            Notification::make()->title('Could not reach Telegram')->body('Try again in a moment.')->danger()->send();
            return;
        }

        if (! $response->successful() || $response->json('ok') !== true) {
            Notification::make()->title('Telegram did not accept the test message')
                ->body('Check the saved bot token and private chat ID, and send /start to your bot.')->danger()->send();
            return;
        }

        Notification::make()->title('Test message sent to your private chat')->success()->send();
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $old = TelegramSetting::find(1)?->credentials ?? [];
        $rules = ['chat' => 'required|regex:/^[1-9][0-9]*$/', 'owner' => 'required|regex:/^[1-9][0-9]*$/'];
        foreach (['token' => 'regex:/^[0-9]+:[A-Za-z0-9_-]+$/', 'secret' => 'regex:/^[A-Za-z0-9_-]{1,256}$/'] as $key => $format) {
            $rules[$key] = [isset($old[$key]) ? 'nullable' : 'required', $format];
        }
        $values = $this->validate($rules);
        TelegramSetting::updateOrCreate(['id' => 1], ['credentials' => array_replace($old, array_filter($values))]);
        $this->reset('token', 'secret');
        Notification::make()->title('Telegram settings saved')->success()->send();
    }
}
