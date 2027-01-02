@props(['place'])

<a
    href="{{ route($place['route']) }}"
    wire:navigate
    @if ($place['hotkey']) data-hotkey="{{ $place['hotkey'] }}" @endif
    @if (\App\Support\Navigation::isCurrent($place)) aria-current="page" @endif
    class="flex min-h-11 flex-col items-center justify-center gap-1 rounded-field px-2 py-1.5 text-center text-xs hover:bg-current/6 aria-[current]:bg-current/12 aria-[current]:font-semibold lg:group-data-expanded/nav:flex-row lg:group-data-expanded/nav:justify-start lg:group-data-expanded/nav:gap-3 lg:group-data-expanded/nav:px-3 lg:group-data-expanded/nav:text-start lg:group-data-expanded/nav:text-base"
>
    <x-icon :name="$place['icon']" class="size-5 shrink-0" aria-hidden="true" />
    <span>{{ $place['label'] }}</span>
    {{ $slot }}
</a>
