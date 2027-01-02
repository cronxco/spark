{{-- The side menu (Cronx Design Framework 12.12): labelled icons from md, the full menu from lg, which the reader can collapse. --}}
@php
    $expanded = session('mary-sidebar-collapsed') !== 'true';
    $admin = \App\Support\Navigation::admin(auth()->user());
@endphp

<nav
    aria-label="Main"
    x-data="{
        expanded: @js($expanded),
        toggle() {
            this.expanded = ! this.expanded;
            fetch(@js(route('mary.toogle-sidebar', absolute: false)) + '?collapsed=' + ! this.expanded);
        },
    }"
    :data-expanded="expanded"
    @if ($expanded) data-expanded @endif
    class="group/nav sticky top-16 hidden h-[calc(100dvh-4rem)] w-24 shrink-0 flex-col gap-1 overflow-y-auto border-e border-base-300 bg-base-raised p-2 md:flex lg:data-expanded:w-60"
>
    @foreach (\App\Support\Navigation::primary() as $place)
        <x-navigation.item :place="$place" />
    @endforeach

    <h2 class="px-2 pt-4 pb-1 text-center text-xs font-semibold text-base-content/70 lg:group-data-expanded/nav:px-3 lg:group-data-expanded/nav:text-start lg:group-data-expanded/nav:text-sm">Explore</h2>
    @foreach (\App\Support\Navigation::explore() as $place)
        <x-navigation.item :place="$place" />
    @endforeach

    <div class="mt-auto flex flex-col gap-1 pt-4">
        @if ($admin)
            <x-navigation.item :place="$admin">
                <span class="text-xs font-normal text-base-content/70 wrap-anywhere lg:group-data-expanded/nav:ms-auto"><span class="sr-only">Version </span>@version</span>
            </x-navigation.item>
        @endif

        <button
            type="button"
            @click="toggle"
            :aria-expanded="expanded"
            aria-expanded="{{ $expanded ? 'true' : 'false' }}"
            data-hotkey="b"
            class="hidden min-h-11 cursor-pointer flex-col items-center justify-center gap-1 rounded-field px-2 py-1.5 text-xs hover:bg-current/6 lg:flex lg:group-data-expanded/nav:flex-row lg:group-data-expanded/nav:justify-start lg:group-data-expanded/nav:gap-3 lg:group-data-expanded/nav:px-3 lg:group-data-expanded/nav:text-base"
        >
            <x-icon name="fas.chevron-right" class="size-5 shrink-0 lg:group-data-expanded/nav:rotate-180" aria-hidden="true" />
            <span x-text="expanded ? 'Collapse' : 'Expand'">{{ $expanded ? 'Collapse' : 'Expand' }}</span>
        </button>
    </div>
</nav>
