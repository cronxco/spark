{{-- The menu on phones (Cronx Design Framework 12.12): the main places, then More. --}}
@php
    $admin = \App\Support\Navigation::admin(auth()->user());
    $more = [...\App\Support\Navigation::explore(), ...($admin ? [$admin] : [])];
    $moreIsCurrent = collect($more)->contains(fn (array $place): bool => \App\Support\Navigation::isCurrent($place));
@endphp

<nav aria-label="Main" class="dock z-30 md:hidden">
    @foreach (\App\Support\Navigation::primary() as $place)
        <a href="{{ route($place['route']) }}" wire:navigate @if (\App\Support\Navigation::isCurrent($place)) aria-current="page" @endif>
            <x-icon :name="$place['icon']" class="size-5" aria-hidden="true" />
            <span class="dock-label">{{ $place['label'] }}</span>
        </a>
    @endforeach

    <button type="button" popovertarget="more-menu" @if ($moreIsCurrent) aria-current="true" @endif>
        <x-icon name="fas.bars" class="size-5" aria-hidden="true" />
        <span class="dock-label">More</span>
    </button>
</nav>

<nav
    id="more-menu"
    popover
    aria-label="More"
    class="fixed inset-x-0 top-auto bottom-[calc(4rem+env(safe-area-inset-bottom))] m-0 max-h-[70dvh] w-full max-w-none overflow-y-auto rounded-t-box bg-base-raised p-3 text-base-content shadow-floating backdrop:bg-black/30 md:hidden"
>
    @foreach ($more as $place)
        @if ($loop->first)
            <h2 class="px-3 pt-2 pb-1 text-sm font-semibold text-base-content/70">Explore</h2>
        @endif
        <a
            href="{{ route($place['route']) }}"
            wire:navigate
            @if (\App\Support\Navigation::isCurrent($place)) aria-current="page" @endif
            @class([
                'flex min-h-11 items-center gap-3 rounded-field px-3 hover:bg-current/6 aria-[current]:bg-current/12 aria-[current]:font-semibold',
                'mt-3' => $place === $admin,
            ])
        >
            <x-icon :name="$place['icon']" class="size-5" aria-hidden="true" />
            {{ $place['label'] }}
            @if ($place === $admin)
                <span class="ms-auto text-xs font-normal text-base-content/70"><span class="sr-only">Version </span>@version</span>
            @endif
        </a>
    @endforeach
</nav>
