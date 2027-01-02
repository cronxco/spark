@php($namePage($title))

<header {{ $attributes->class(['mb-6 lg:mb-8']) }}>
    @if ($parentUrl)
        <a href="{{ $parentUrl }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent hover:underline">
            <x-icon name="fas.arrow-left" class="size-4" aria-hidden="true" />
            {{ $parentName }}
        </a>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
        <div class="min-w-0 flex-1 basis-48">
            <h1 @class(['flex items-center gap-2 text-xl font-bold wrap-anywhere sm:text-2xl lg:text-3xl', is_string($title) ? '' : $title?->attributes->get('class')])>
                @if ($icon)
                    <x-icon :name="$icon" :class="$iconClasses ?? 'size-5'" aria-hidden="true" />
                @endif

                <span>{{ $title }}</span>
            </h1>

            @if ($subtitle)
                <div @class(['mt-1 text-base-content/70', is_string($subtitle) ? '' : $subtitle?->attributes->get('class')])>{{ $subtitle }}</div>
            @endif
        </div>

        @if ($middle)
            <div @class(['order-last flex grow items-center justify-center gap-3 sm:order-none', is_string($middle) ? '' : $middle?->attributes->get('class')])>
                <div class="w-full lg:w-auto">{{ $middle }}</div>
            </div>
        @endif

        @if ($actions)
            <div @class(['flex items-center gap-3', is_string($actions) ? '' : $actions?->attributes->get('class')])>{{ $actions }}</div>
        @endif
    </div>

    @if ($separator)
        <hr class="mt-3 border-t border-base-content/10" />

        @if ($progressIndicator)
            <div class="-mt-px h-0.5">
                <progress
                    class="progress {{ $progressIndicatorClass }} block h-0.5 w-full"
                    aria-label="Loading"
                    wire:loading
                    @if ($progressTarget()) wire:target="{{ $progressTarget() }}" @endif
                ></progress>
            </div>
        @endif
    @endif
</header>
