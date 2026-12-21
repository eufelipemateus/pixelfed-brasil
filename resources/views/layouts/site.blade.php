@php
    $siteName = config('pixelfed.brasil.enabled') ? 'Pixelfed Brasil' : (config_cache('app.name') ?: 'Pixelfed');
    $pageTitle = trim(View::yieldContent('title'));
    $description = trim(View::yieldContent('description'));
    $canonical = trim(View::yieldContent('canonical')) ?: request()->url();
    $openRegistration = (bool) config_cache('pixelfed.open_registration');
    $loginHref = '/login?next='.urlencode(request()->getRequestUri());
    $brandImage = config('pixelfed.brasil.enabled') ? url('/img/pixelfed_transparent.png') : url('/img/pixelfed.png');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $pageTitle }} · {{ $siteName }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $brandImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0b0b0c" media="(prefers-color-scheme: dark)">
    @if (config('pixelfed.brasil.enabled'))
        <link rel="icon" type="image/png" href="/img/pixelfed_transparent.png">
        <link rel="apple-touch-icon" href="/img/pixelfed_transparent.png">
    @else
        <x-app-icons />
    @endif
    <script>
        (function () {
            var theme = null;
            try { theme = localStorage.getItem('pf:theme'); } catch (e) {}
            document.documentElement.dataset.theme = theme === 'dark' || (theme !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        })();
    </script>
    @vite('resources/css/app.css')
    @yield('head')
</head>
<body class="min-h-dvh bg-bg text-ink antialiased">
    <a href="#content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-10 focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-bg">{{ __('Skip to content') }}</a>
    <header class="border-b border-line">
        <div class="mx-auto flex min-h-[72px] w-full max-w-[75rem] flex-wrap items-center justify-between gap-x-4 gap-y-2 px-6">
            <a href="/" class="flex min-h-11 items-center gap-2.5 font-display text-[21px] font-bold tracking-[-0.03em]">
                @if (config('pixelfed.brasil.enabled'))
                    <img src="/img/pixelfed_transparent.png" width="44" height="44" alt="" class="size-11 object-contain">
                @else
                    <x-auth.mark class="size-7" width="28" height="28" />
                @endif
                <span class="max-[420px]:sr-only">{{ $siteName }}</span>
            </a>
            <nav aria-label="{{ __('Account') }}" class="flex items-center gap-2">
                @auth
                    <a href="/" class="inline-flex h-11 items-center justify-center rounded-full bg-ink px-[18px] text-[15px] font-semibold text-bg">{{ __('Open :app', ['app' => $siteName]) }}</a>
                @else
                    <a href="{{ $loginHref }}" class="inline-flex h-11 items-center justify-center rounded-full border-[1.5px] border-ink px-[18px] text-[15px] font-semibold">{{ __('Log in') }}</a>
                    @if ($openRegistration)
                        <a href="/register" class="inline-flex h-11 items-center justify-center rounded-full bg-ink px-[18px] text-[15px] font-semibold text-bg">{{ __('Create account') }}</a>
                    @endif
                @endauth
            </nav>
        </div>
    </header>

    <main id="content" class="mx-auto w-full max-w-[1152px] px-6 pt-10 pb-20 sm:pt-14">
        @yield('content')
    </main>

    <footer class="border-t border-line">
        <div class="mx-auto flex w-full max-w-[1152px] flex-wrap items-center justify-between gap-x-6 gap-y-3 px-6 py-8 text-small text-mute">
            <span>
                {{ config('pixelfed.domain.app') }}
                @if (config('instance.limit_users_active.enabled'))
                    · {{ \App\Services\SessionService::getTotalActiveSessions() }} {{ __('site.online_users') }}
                @endif
            </span>
            <nav aria-label="{{ __('Footer') }}" class="flex flex-wrap gap-x-5 gap-y-2">
                <a href="/about" class="hover:text-ink">{{ __('site.about') }}</a>
                @if (config('pixelfed.brasil.enabled'))
                    <a href="/donate" class="hover:text-ink">{{ __('site.donate') }}</a>
                    <a href="/app" class="hover:text-ink">App</a>
                @endif
                <a href="/site/help" class="hover:text-ink">{{ __('site.help') }}</a>
                <a href="/site/terms" class="hover:text-ink">{{ __('site.terms') }}</a>
                <a href="/site/privacy" class="hover:text-ink">{{ __('site.privacy') }}</a>
                <a href="/site/language" class="hover:text-ink">{{ __('site.language') }}</a>
                @if (config('pixelfed.brasil.enabled'))
                    <span>Mantido por <a href="https://felipemateus.com" rel="noopener" class="hover:text-ink">Felipe Mateus</a></span>
                @endif
            </nav>
        </div>
    </footer>
</body>
</html>
