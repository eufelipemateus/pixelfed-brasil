@php
    $organizationId = url('/').'#organization';
    $websiteId = url('/').'#website';
    $donateActionId = url('/donate').'#donate-action';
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
                '@type' => 'DonateAction',
                '@id' => $donateActionId,
                'name' => __('site.donate_button'),
                'description' => __('site.donate_monthly_help'),
                'recipient' => ['@id' => $organizationId],
                'target' => 'https://apoia.se/pixelfedbrasil',
            ],
            [
                '@type' => 'WebPage',
                '@id' => url('/donate').'#webpage',
                'url' => url('/donate'),
                'name' => __('site.donate_title'),
                'description' => strip_tags(__('site.donate_intro')),
                'inLanguage' => str_replace('_', '-', app()->getLocale()),
                'isPartOf' => ['@id' => $websiteId],
                'about' => ['@id' => $organizationId],
                'potentialAction' => ['@id' => $donateActionId],
            ],
        ],
    ];
@endphp
@extends('layouts.site')

@section('title', __('site.donate_title'))
@section('description', strip_tags(__('site.donate_intro')))
@section('canonical', url('/donate'))

@section('head')
    <script type="application/ld+json">@json($schema)</script>
@endsection

@section('content')
    <div class="mx-auto w-full max-w-[1080px]">
        <div class="grid min-w-0 gap-10 lg:grid-cols-[minmax(0,1fr)_420px] lg:items-center lg:gap-14">
            <header class="min-w-0">
                <span class="inline-flex rounded-full bg-tile px-3 py-1.5 text-small font-semibold text-ink-soft">Pixelfed Brasil · {{ __('site.donate') }}</span>
                <h1 class="mt-5 max-w-[640px] font-display text-[clamp(42px,5vw,62px)] leading-[1.04] font-bold tracking-[-0.045em] text-balance">{{ __('site.donate_title') }}</h1>
                <p class="mt-6 max-w-[610px] text-[18px] leading-[1.6] text-ink-soft">{{ strip_tags(__('site.donate_intro')) }}</p>
                <ul class="mt-8 flex flex-wrap gap-2.5 text-small font-semibold text-ink-soft" aria-label="{{ __('site.donate_values_title') }}">
                    @foreach (['ads', 'data', 'investors'] as $value)
                        <li class="inline-flex items-center gap-2 rounded-full border border-line px-3.5 py-2">
                            <span class="size-1.5 rounded-full bg-[#f97316]" aria-hidden="true"></span>
                            {{ __('site.donate_value_'.$value) }}
                        </li>
                    @endforeach
                </ul>
            </header>

            <section class="min-w-0 overflow-hidden rounded-[28px] border border-line bg-surface shadow-[0_24px_65px_-45px_rgb(0_0_0/0.45)]" aria-labelledby="donate-card-title">
                <div class="h-2" style="background: linear-gradient(90deg, #ffb000 0%, #ff6600 42%, #e91e63 72%, #20b66a 100%)" aria-hidden="true"></div>
                <div class="p-6 sm:p-8">
                    <div class="flex items-center gap-4">
                        <span class="flex size-[76px] shrink-0 items-center justify-center rounded-[22px] bg-tile">
                            <img src="/img/pixelfed_transparent.png" width="68" height="68" alt="" class="size-[68px] object-contain">
                        </span>
                        <div class="min-w-0">
                            <p class="text-small font-semibold text-mute">Apoia.se</p>
                            <h2 id="donate-card-title" class="font-display text-[24px] leading-[1.15] font-bold tracking-[-0.035em]">Pixelfed Brasil</h2>
                        </div>
                    </div>

                    <p class="mt-6 text-[17px] leading-[1.55] text-ink-soft">{{ __('site.donate_monthly_help') }}</p>
                    <a href="https://apoia.se/pixelfedbrasil" target="_blank" rel="noopener noreferrer" class="mt-7 inline-flex min-h-12 w-full items-center justify-center rounded-full bg-ink px-5 py-3 text-center text-[14px] font-bold text-bg transition-colors hover:bg-[#ff6600] hover:text-white focus-visible:bg-[#ff6600] focus-visible:text-white">
                        {{ __('site.donate_button') }} <span class="ml-2" aria-hidden="true">↗</span>
                    </a>
                    <p class="mt-4 text-center text-small leading-[1.5] text-mute">{{ __('site.donate_redirect_notice') }}</p>
                </div>
            </section>
        </div>

        <section class="mt-14 border-t border-line pt-8 sm:mt-16" aria-labelledby="donate-impact-title">
            <h2 id="donate-impact-title" class="font-display text-[25px] leading-[1.15] font-bold tracking-[-0.035em]">{{ __('site.donate_impact_title') }}</h2>
            <div class="mt-5 grid min-w-0 gap-4 md:grid-cols-3">
                @foreach (['server', 'storage', 'maintenance'] as $index => $item)
                    <section class="min-w-0 rounded-[22px] bg-tile p-6">
                        <span class="text-small font-bold tabular-nums text-[#d45e0a] dark:text-[#ff9a45]">0{{ $index + 1 }}</span>
                        <h3 class="mt-4 font-display text-[21px] font-bold tracking-[-0.025em]">{{ __('site.donate_'.$item.'_title') }}</h3>
                        <p class="mt-2 text-[15px] leading-[1.55] text-mute">{{ strip_tags(__('site.donate_'.$item.'_desc')) }}</p>
                    </section>
                @endforeach
            </div>
        </section>
    </div>
@endsection
