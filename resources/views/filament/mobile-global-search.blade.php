@if (filament()->isGlobalSearchEnabled())
    <div
        class="admin-mobile-search"
        x-data="{ expanded: false }"
        x-id="['drawer-search']"
        x-on:keydown.escape="
            if (expanded) {
                expanded = false
                $refs.trigger.focus()
            }
        "
    >
        <x-filament::button
            color="gray"
            :icon="\Filament\Support\Icons\Heroicon::MagnifyingGlass"
            x-ref="trigger"
            x-bind:aria-expanded="expanded"
            x-bind:aria-controls="$id('drawer-search')"
            x-on:click="
                expanded = ! expanded
                if (expanded) $nextTick(() => $refs.search.querySelector('input[type=search]')?.focus())
            "
            class="admin-mobile-search-trigger"
        >
            {{ __('filament-panels::global-search.field.label') }}
        </x-filament::button>

        <div x-cloak x-show="expanded" x-ref="search" x-bind:id="$id('drawer-search')">
            @livewire(\Filament\Livewire\GlobalSearch::class, [], key('admin-drawer-global-search'))
        </div>
    </div>
@endif
