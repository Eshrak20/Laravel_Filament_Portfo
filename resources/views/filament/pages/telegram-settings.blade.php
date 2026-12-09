<x-filament-panels::page>
    <style>
        .telegram-form { display: grid; gap: 1.5rem; }
        .telegram-fields { display: grid; gap: 1.25rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr)); }
        .telegram-field { display: grid; align-content: start; gap: .5rem; }
        .telegram-field label { font-size: .875rem; font-weight: 600; }
        .telegram-error { color: var(--danger-600); font-size: .875rem; }
        .telegram-actions { display: flex; justify-content: end; gap: .75rem; flex-wrap: wrap; }
    </style>
    <form wire:submit="save" class="telegram-form">
        @foreach ([
            ['Bot credentials', 'heroicon-o-key', 'Leave a saved token or secret blank to keep its current value.', [
                ['token', 'Bot token', 'heroicon-o-key'],
                ['secret', 'Webhook secret', 'heroicon-o-lock-closed'],
            ]],
            ['Private conversation', 'heroicon-o-chat-bubble-left-right', 'Choose where visitor messages go and whose replies reach the website.', [
                ['chat', 'Private chat ID', 'heroicon-o-chat-bubble-left'],
                ['owner', 'Owner user ID', 'heroicon-o-user'],
            ]],
        ] as [$heading, $icon, $description, $fields])
            <x-filament::section :heading="$heading" :icon="$icon" :description="$description">
                <div class="telegram-fields">
                    @foreach ($fields as [$key, $label, $fieldIcon])
                        @php($sensitive = in_array($key, ['token', 'secret'], true))
                        <div class="telegram-field">
                            <label for="telegram-{{ $key }}">{{ $label }}</label>
                            <x-filament::input.wrapper :prefix-icon="$fieldIcon" :valid="! $errors->has($key)">
                                <x-filament::input id="telegram-{{ $key }}" wire:model="{{ $key }}"
                                    :type="$sensitive ? 'password' : 'text'" :inputmode="$sensitive ? 'text' : 'numeric'"
                                    autocomplete="off" :aria-invalid="$errors->has($key) ? 'true' : 'false'"
                                    :aria-describedby="$errors->has($key) ? 'error-'.$key : null" />
                            </x-filament::input.wrapper>
                            @error($key)
                                <span class="telegram-error" id="error-{{ $key }}" role="alert">{{ $message }}</span>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endforeach
        <div class="telegram-actions">
            <x-filament::button type="button" color="gray" icon="heroicon-o-paper-airplane"
                wire:click="testConnection" wire:loading.attr="disabled"
                title="Send a test message using the saved credentials">Test connection</x-filament::button>
            <x-filament::button type="submit" icon="heroicon-o-check">Save settings</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
