<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="/manifest.json" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#022441" media="(prefers-color-scheme: dark)">
    <!-- Desktop favicons -->
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="icon" sizes="16x16 32x32 64x64" href="/favicon.ico">
    <link rel="icon" type="image/png" sizes="196x196" href="/favicon-192.png">
    <link rel="icon" type="image/png" sizes="160x160" href="/favicon-160.png">
    <link rel="icon" type="image/png" sizes="96x96" href="/favicon-96.png">
    <link rel="icon" type="image/png" sizes="64x64" href="/favicon-64.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16.png">
    <!-- iOS/PWA icons -->
    <link rel="apple-touch-icon" sizes="180x180" href="/icons/Spark-iOS-Default-60x60@3x.png">
    <link rel="apple-touch-icon" sizes="167x167" href="/icons/Spark-iOS-Default-83.5x83.5@2x.png">
    <link rel="apple-touch-icon" sizes="152x152" href="/icons/Spark-iOS-Default-76x76@2x.png">
    <link rel="apple-touch-icon" sizes="120x120" href="/icons/Spark-iOS-Default-60x60@2x.png">
    <link rel="apple-touch-icon" sizes="114x114" href="/icons/Spark-iOS-Default-38x38@3x.png">
    <link rel="apple-touch-icon" sizes="80x80" href="/icons/Spark-iOS-Default-40x40@2x.png">
    <link rel="apple-touch-icon" sizes="76x76" href="/icons/Spark-iOS-Default-38x38@2x.png">
    <link rel="apple-touch-icon" sizes="60x60" href="/icons/Spark-iOS-Default-20x20@3x.png">
    <link rel="apple-touch-icon" sizes="58x58" href="/icons/Spark-iOS-Default-29x29@2x.png">
    <link rel="apple-touch-icon" sizes="40x40" href="/icons/Spark-iOS-Default-20x20@2x.png">
    @php($pageTitle = $title ?? request()->attributes->get('page_title'))
    <title>{{ $pageTitle ? $pageTitle.' - '.config('app.name') : config('app.name') }}</title>

    <!-- Scripts -->
    <script async src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
    <!-- <script src="https://cdn.plaid.com/link/v2/stable/link-initialize.js" async></script> -->
    <script defer src="//cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
    {{-- <script>hljs.highlightAll();</script> --}}
    <script src="https://unpkg.com/pretty-json-custom-element/index.js" async></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <!-- <link rel="stylesheet" href="//cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark-dimmed.min.css"> -->

    <!-- EasyMDE (required by MaryUI x-markdown) -->
    <link rel="stylesheet" href="https://unpkg.com/easymde/dist/easymde.min.css">
    <script src="https://unpkg.com/easymde/dist/easymde.min.js"></script>

    <!-- Leaflet.js for maps -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <!-- Leaflet MarkerCluster -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>

    @if (config('sentry.js.dsn'))
    <script>
        window.SENTRY_DSN = "{{ config('sentry.js.dsn') }}";
    </script>
    @endif
    <script>
        window.SENTRY_RELEASE = "{{ config('sentry.release') }}";
        window.SENTRY_ENVIRONMENT = "{{ app()->environment() }}";
    </script>
</head>

<body class="bg-base-100 font-sans antialiased">

    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:bg-base-100 focus:p-3">Skip to content</a>

    <x-navigation.navbar />

    <div class="flex">
        <x-navigation.menu />

        <main id="main" tabindex="-1" class="min-w-0 flex-1 p-4 pb-[calc(6rem+env(safe-area-inset-bottom))] focus:outline-none md:pb-4 lg:p-6">
            @if (auth()->user()?->is_admin && \App\Support\AdminTenant::isGodMode())
                <div class="alert alert-soft alert-warning mb-4" role="status">
                    <x-icon name="fas.triangle-exclamation" class="size-5" aria-hidden="true" />
                    <span>God Mode is on: admin pages show everything across all users. Every page you open is logged.</span>
                    <form method="POST" action="{{ route('admin.god-mode.disable') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm">Turn off God Mode</button>
                    </form>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>

    <x-navigation.dock />

    {{-- No menu item has this day, so its shortcut needs a link of its own. --}}
    <a hidden href="{{ route('day.yesterday') }}" wire:navigate data-hotkey="g y">Yesterday</a>

    {{-- TOAST area --}}
    <x-toast />

    <script>
        (function() {
            if (window.__copyListenerAdded) {
                return;
            }
            window.__copyListenerAdded = true;

            window.addEventListener('reset-card-views', function(event) {
                Object.keys(localStorage)
                    .filter((key) => key.startsWith(`spark_card_views_${event.detail.user}_`))
                    .forEach((key) => localStorage.removeItem(key));

                window.toast({
                    toast: {
                        title: 'Cards you have seen will show again on your next visit',
                        css: 'alert-success',
                        timeout: 6000,
                        noProgress: true,
                    },
                });
            });

            window.addEventListener('copy-to-clipboard', async function(event) {
                var detail = event && event.detail ? event.detail : {};
                var text = typeof detail.url === 'string' ? detail.url : '';

                if (!text) {
                    return;
                }

                try {
                    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                        await navigator.clipboard.writeText(text);
                    } else {
                        var textarea = document.createElement('textarea');
                        textarea.value = text;
                        textarea.setAttribute('readonly', '');
                        textarea.style.position = 'absolute';
                        textarea.style.left = '-9999px';
                        document.body.appendChild(textarea);
                        textarea.select();
                        document.execCommand('copy');
                        document.body.removeChild(textarea);
                    }
                } catch (err) {
                    console.error('Failed to copy to clipboard', err);
                }
            });
        })();
    </script>

    <!-- Global Card Streams Component -->
    <livewire:card-streams />

    <!-- Spotlight Command Palette -->
    @livewire('spotlight-pro')

    <!-- Keyboard Shortcuts Help Modal -->
    <livewire:hotkey-help-modal />

    <!-- Bookmark URL Modal -->
    <livewire:bookmark-url />

</body>

</html>
