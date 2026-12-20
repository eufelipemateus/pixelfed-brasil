@php
    $meta ??= \App\Services\WebUiMeta::basic();
    $brasilAbout = strtolower((string) config('pixelfed.domain.app')) === 'pixelfed.com.br' ? [
        'journey' => __('site.about_journey'),
        'intro' => strip_tags(__('site.about_intro')),
        'instanceTitle' => __('site.about_section_pixelfedbr_title'),
        'instanceText' => strip_tags(__('site.about_section_pixelfedbr_text')),
        'missionTitle' => __('site.our_mission'),
        'missionText' => strip_tags(__('site.our_mission_text')),
        'founderTitle' => __('site.who_makes_pixelfed_brasil'),
        'founderText' => __('site.founder_intro'),
        'history2022Title' => __('site.history_2022_title'),
        'history2022Text' => __('site.history_2022_text'),
        'history2023Title' => __('site.history_2023_title'),
        'history2023Text' => __('site.history_2023_text'),
        'privacyTitle' => __('site.commitment_lgpd_title'),
        'privacyText' => strip_tags(__('site.commitment_lgpd_text')),
        'supportTitle' => __('site.support_our_instance'),
        'supportText' => __('site.support_our_instance_text'),
        'donate' => __('site.donate'),
        'independentTitle' => __('site.not_what_we_are_title'),
        'independentText' => strip_tags(__('site.not_what_we_are_text')),
    ] : null;
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $meta->title }}</title>
@if ($meta->description)
    <meta name="description" content="{{ $meta->description }}">
@endif
@if ($meta->robots)
    <meta name="robots" content="{{ $meta->robots }}">
@endif
@if ($meta->canonical)
    <link rel="canonical" href="{{ $meta->canonical }}">
@endif
    <meta property="og:site_name" content="{{ $meta->siteName }}">
    <meta property="og:title" content="{{ $meta->ogTitle ?? $meta->title }}">
    <meta property="og:type" content="{{ $meta->type }}">
@if ($meta->canonical)
    <meta property="og:url" content="{{ $meta->canonical }}">
@endif
@if ($meta->description)
    <meta property="og:description" content="{{ $meta->description }}">
@endif
@if ($meta->image)
    <meta property="og:image" content="{{ $meta->image }}">
@if ($meta->imageAlt)
    <meta property="og:image:alt" content="{{ $meta->imageAlt }}">
@endif
@endif
    <meta name="twitter:card" content="{{ $meta->card }}">
@foreach ($meta->properties as $property => $content)
    <meta property="{{ $property }}" content="{{ $content }}">
@endforeach
@foreach ($meta->links as $link)
    <link rel="{{ $link['rel'] }}"{!! isset($link['type']) ? ' type="'.e($link['type']).'"' : '' !!} href="{{ $link['href'] }}"{!! isset($link['title']) ? ' title="'.e($link['title']).'"' : '' !!}>
@endforeach
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0b0b0c" media="(prefers-color-scheme: dark)">
    <x-app-icons :manifest="true" />
    <script>
        (function () {
            var root = document.documentElement;
            var theme = null;
            var layout = null;
            try {
                theme = localStorage.getItem('pf:theme');
                layout = localStorage.getItem('pf:layout');
            } catch (e) {}
            var dark = theme === 'dark' || (theme !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            root.dataset.theme = dark ? 'dark' : 'light';
            root.dataset.layout = layout === 'dock' ? 'dock' : 'rail';
            if (theme === 'light' || theme === 'dark') {
                document.querySelectorAll('meta[name="theme-color"]').forEach(function (meta) {
                    meta.setAttribute('content', dark ? '#0b0b0c' : '#ffffff');
                    meta.removeAttribute('media');
                });
                document.querySelector('meta[name="color-scheme"]').setAttribute('content', theme);
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/main.ts'])
</head>
<body>
    <div
        id="app"
        data-base="{{ $base ?? '/' }}"
        data-name="{{ $meta->siteName }}"
        data-domain="{{ config('pixelfed.domain.app') }}"
        data-brasil-about="{{ $brasilAbout ? json_encode($brasilAbout, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : '' }}"
        data-online-users="{{ config('instance.limit_users_active.enabled') ? \App\Services\SessionService::getTotalActiveSessions() : 0 }}"
        data-online-enabled="{{ config('instance.limit_users_active.enabled') ? '1' : '0' }}"
        data-guest="{{ auth()->check() ? '0' : '1' }}"
        data-landing="{{ auth()->check() ? '' : \App\Services\LandingLayoutService::layout() }}"
        data-welcome="{{ auth()->check() && \App\Services\StarterKitPickService::shouldWelcome(auth()->user()) ? '1' : '0' }}"
        data-remote-kits="{{ \App\Services\RemoteStarterKitService::enabled() ? '1' : '0' }}"
        data-intents="{{ \App\Services\ActivityIntentService::enabled() ? '1' : '0' }}"
        data-build="{{ \App\Services\WebUiBuildService::current() }}"
        data-story-link-followers="{{ \App\Services\StoryService::linkMinFollowers() }}"
        data-static-header="{{ config_cache('instance.static_header.default') ? '1' : '0' }}"
        data-static-header-locked="{{ config_cache('instance.static_header.locked') ? '1' : '0' }}"
    ></div>
</body>
</html>
