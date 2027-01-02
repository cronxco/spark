<x-layouts.app title="Admin">
    <x-header title="Admin" subtitle="Data checks, logs and system tools" separator />

    <ul class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
        @foreach (\App\Support\AdminPages::visible() as $page)
            <li>
                <a href="{{ route($page['route']) }}" wire:navigate class="surface-card surface-card-link flex h-full items-start gap-3 p-4">
                    <span class="grid size-7.5 shrink-0 place-items-center rounded-field bg-base-300">
                        <x-icon :name="$page['icon']" class="size-4" aria-hidden="true" />
                    </span>
                    <span>
                        <span class="block font-semibold">{{ $page['title'] }}</span>
                        <span class="block text-sm text-base-content/70">{{ $page['subtitle'] }}</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</x-layouts.app>
