{{-- The navbar (Cronx Design Framework 12.12): name, search, add, notifications, account, at every width. --}}
<header class="sticky top-0 z-30 flex h-16 items-center gap-1 bg-base-raised px-4 shadow-raised">
    <x-app-brand />

    <livewire:spotlight-toggle />

    <a href="{{ route('manual-log.index') }}" wire:navigate class="btn btn-ghost btn-square size-11" aria-label="Log activity" title="Log activity" data-hotkey="g c">
        <x-icon name="fas.plus" class="size-5" aria-hidden="true" />
    </a>

    @auth
        @livewire('global-progress-indicator')

        <details class="dropdown dropdown-end" x-data @click.outside="$el.open = false" @keydown.escape="$el.open = false">
            <summary class="btn btn-ghost btn-square size-11" aria-label="Account" title="Account">
                <span class="grid size-8 place-items-center rounded-full bg-accent text-xs text-accent-content">{{ auth()->user()->initials() }}</span>
            </summary>
            <ul class="menu dropdown-content z-40 mt-2 max-h-[calc(100dvh-5rem)] w-64 flex-nowrap overflow-y-auto rounded-box bg-base-raised shadow-floating">
                @foreach (\App\Support\Navigation::account() as $place)
                    <li>
                        <a
                            href="{{ route($place['route']) }}"
                            wire:navigate
                            class="min-h-11 items-center"
                            @if ($place['hotkey']) data-hotkey="{{ $place['hotkey'] }}" @endif
                            @if (\App\Support\Navigation::isCurrent($place)) aria-current="page" @endif
                        >{{ $place['label'] }}</a>
                    </li>
                @endforeach
                <li>
                    <button type="button" class="min-h-11" @click="Livewire.dispatch('toggle-hotkey-help'); $el.closest('details').open = false" data-hotkey="?">Keyboard shortcuts</button>
                </li>
                <li>
                    <button type="button" class="min-h-11" @click="$dispatch('reset-card-views', { user: @js((string) auth()->id()) }); $el.closest('details').open = false">Show seen cards again</button>
                </li>
                <li>
                    <form method="POST" action="{{ route('logout') }}" class="p-0">
                        @csrf
                        <button type="submit" class="min-h-11 w-full cursor-pointer px-3 text-start">Log out</button>
                    </form>
                </li>
                <li>
                    <a href="{{ route('updates.index') }}" wire:navigate class="min-h-11 items-center justify-between">Version <span class="text-base-content/70">@version</span></a>
                </li>
            </ul>
        </details>
    @endauth
</header>
