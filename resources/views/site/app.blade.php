@php
    $downloads = [
        ['url' => 'https://pixelfed.app.br', 'icon' => '🌐', 'title' => __('site.app_download_web'), 'description' => __('site.app_download_web_desc')],
        ['url' => 'https://snapcraft.io/pixelfed-brasil', 'badge' => '/img/site/app/snap-store.svg', 'badge_alt' => 'Snap Store', 'badge_width' => 182, 'badge_height' => 56, 'title' => __('site.app_download_linux'), 'description' => __('site.app_download_linux_desc')],
        ['url' => 'https://apps.microsoft.com/detail/9ntgldsdchpx', 'badge' => '/img/site/app/microsoft-store.svg', 'badge_alt' => 'Microsoft Store', 'badge_width' => 161, 'badge_height' => 44, 'title' => __('site.app_download_windows'), 'description' => __('site.app_download_windows_desc')],
        ['url' => 'https://play.google.com/store/apps/details?id=br.com.pixelfed.app', 'badge' => '/img/site/app/google-play.png', 'badge_alt' => 'Google Play', 'badge_width' => 646, 'badge_height' => 250, 'title' => __('site.app_download_android'), 'description' => __('site.app_download_android_desc')],
    ];
    $organizationId = url('/').'#organization';
    $websiteId = url('/').'#website';
    $softwareId = url('/app').'#software';
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $organizationId,
                'name' => 'Pixelfed Brasil',
                'url' => url('/'),
                'logo' => url('/img/pixelfed_transparent.png'),
            ],
            [
                '@type' => 'WebSite',
                '@id' => $websiteId,
                'name' => 'Pixelfed Brasil',
                'url' => url('/'),
                'publisher' => ['@id' => $organizationId],
            ],
            [
                '@type' => 'SoftwareApplication',
                '@id' => $softwareId,
                'name' => __('site.app_schema_name'),
                'description' => __('site.app_description'),
                'url' => $downloads[0]['url'],
                'image' => url('/img/pixelfed_transparent.png'),
                'inLanguage' => str_replace('_', '-', app()->getLocale()),
                'operatingSystem' => ['Web', 'Linux', 'Windows', 'Android'],
                'applicationCategory' => 'SocialNetworkingApplication',
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'BRL'],
                'installUrl' => array_slice(array_column($downloads, 'url'), 1),
                'publisher' => ['@id' => $organizationId],
                'mainEntityOfPage' => ['@id' => url('/app').'#webpage'],
            ],
            [
                '@type' => 'WebPage',
                '@id' => url('/app').'#webpage',
                'url' => url('/app'),
                'name' => __('site.app_title'),
                'description' => __('site.app_description'),
                'inLanguage' => str_replace('_', '-', app()->getLocale()),
                'isPartOf' => ['@id' => $websiteId],
                'mainEntity' => ['@id' => $softwareId],
            ],
        ],
    ];
@endphp
@extends('layouts.site')

@section('title', __('site.app_title'))
@section('description', __('site.app_description'))
@section('canonical', url('/app'))

@section('head')
    <script type="application/ld+json">@json($schema)</script>
@endsection

@section('content')
    <header class="grid gap-8 md:grid-cols-[minmax(0,1fr)_320px] md:items-center md:gap-12">
        <div>
            <span class="inline-flex rounded-full bg-tile px-3 py-1.5 text-small font-semibold text-ink-soft">Pixelfed Brasil · App</span>
            <h1 class="mt-5 font-display text-[clamp(34px,5vw,56px)] leading-[1.06] font-bold tracking-[-0.045em] text-balance">{{ __('site.app_title') }}</h1>
            <p class="mt-5 max-w-[650px] text-[18px] leading-[1.55] text-mute">{{ __('site.app_description') }}</p>
            <a href="#plataformas" class="mt-7 inline-flex h-12 items-center justify-center rounded-full bg-ink px-7 font-semibold text-bg transition-colors hover:bg-[#ff6600]">{{ __('site.app_platforms_title') }}</a>
        </div>
        <div class="flex min-h-[280px] items-center justify-center overflow-hidden rounded-[32px]" style="background: linear-gradient(118deg, #ffb000 0%, #ff7725 14%, #ff5c34 26%, #eb0256 40%, #ff257e 50%, #a63fdb 62%, #0087ff 78%, #00fff0 90%, #03ff6e 100%)">
            <span class="flex size-40 items-center justify-center rounded-[36px] bg-bg/95 shadow-2xl">
                <img src="/img/pixelfed_transparent.png" width="144" height="144" alt="Pixelfed Brasil" class="size-36 object-contain">
            </span>
        </div>
    </header>

    <section class="mt-16 border-t border-line pt-10" aria-labelledby="app-features">
        <h2 id="app-features" class="max-w-[760px] font-display text-[28px] leading-[1.15] font-bold tracking-[-0.035em]">{{ __('site.app_features_title') }}</h2>
        <ul class="mt-6 grid gap-x-10 md:grid-cols-2">
            @foreach (['fediverse' => '🌍', 'portuguese' => '🇧🇷', 'privacy' => '🔒', 'photography' => '✨'] as $feature => $icon)
                <li class="flex gap-4 border-t border-line py-5">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-tile text-[21px]" aria-hidden="true">{{ $icon }}</span>
                    <p class="pt-1 text-[16px] leading-[1.55] text-ink-soft">{{ __('site.app_feature_'.$feature) }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    <section id="plataformas" class="mt-14 border-t border-line pt-10" aria-labelledby="app-platforms">
        <h2 id="app-platforms" class="font-display text-[28px] font-bold tracking-[-0.035em]">{{ __('site.app_platforms_title') }}</h2>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($downloads as $download)
                <a href="{{ $download['url'] }}" target="_blank" rel="noopener noreferrer" class="group flex min-h-[220px] flex-col rounded-[28px] bg-tile p-6 transition-colors hover:bg-screen focus-visible:outline-2 focus-visible:outline-accent">
                    <span class="flex h-14 w-full items-center overflow-hidden">
                        @if (isset($download['badge']))
                            <img src="{{ $download['badge'] }}" alt="{{ $download['badge_alt'] }}" width="{{ $download['badge_width'] }}" height="{{ $download['badge_height'] }}" class="w-[182px] max-w-full object-contain {{ $download['badge_alt'] === 'Google Play' ? 'h-[70px]' : 'h-14' }}">
                        @else
                            <span class="inline-flex h-14 w-[182px] max-w-full items-center gap-3 rounded-[4px] border border-[#5f5f5f] bg-[#202020] px-3 text-white">
                                <span class="text-[28px] leading-none" aria-hidden="true">{{ $download['icon'] }}</span>
                                <span class="text-[13px] leading-[1.15] font-semibold">{{ $download['title'] }}</span>
                            </span>
                        @endif
                    </span>
                    <h3 class="mt-6 font-display text-[21px] font-bold tracking-[-0.025em]">{{ $download['title'] }} <span aria-hidden="true" class="text-mute group-hover:text-ink">↗</span></h3>
                    <p class="mt-2 text-small leading-[1.5] text-mute">{{ $download['description'] }}</p>
                </a>
            @endforeach
        </div>
    </section>
@endsection
