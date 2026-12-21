@php
    $brasil = (bool) config('pixelfed.brasil.enabled');
    $siteName = config_cache('app.name') ?: 'Pixelfed';
    $banner = config_cache('app.banner_image');
    $banner = is_string($banner) && $banner !== '' && ! str_ends_with($banner, 'headers/default.jpg') ? $banner : null;
    $organizationId = url('/').'#organization';
    $websiteId = url('/').'#website';
    $felipeProfile = 'https://pixelfed.com.br/eufelipemateus';
    $pedroProfile = 'https://pixelfed.com.br/pedrohavay';
    $eduardoProfile = 'https://pixelfed.com.br/EduardoAlves';
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $organizationId,
                'name' => 'Pixelfed Brasil',
                'url' => url('/'),
                'logo' => url('/img/pixelfed_transparent.png'),
                'description' => __('site.about_description'),
                'foundingDate' => '2022',
                'founder' => ['@id' => $felipeProfile],
                'member' => [['@id' => $felipeProfile], ['@id' => $pedroProfile], ['@id' => $eduardoProfile]],
                'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'BR'],
                'sameAs' => ['https://apoia.se/pixelfedbrasil', 'https://github.com/eufelipemateus/pixelfed-brasil'],
            ],
            [
                '@type' => 'Person',
                '@id' => $felipeProfile,
                'name' => 'Felipe Mateus',
                'url' => $felipeProfile,
                'jobTitle' => __('site.platform_admin'),
                'worksFor' => ['@id' => $organizationId],
            ],
            [
                '@type' => 'Person',
                '@id' => $pedroProfile,
                'name' => 'Pedro Havay',
                'url' => $pedroProfile,
                'jobTitle' => __('site.platform_admin'),
                'worksFor' => ['@id' => $organizationId],
            ],
            [
                '@type' => 'Person',
                '@id' => $eduardoProfile,
                'name' => 'Eduardo Alves',
                'url' => $eduardoProfile,
                'jobTitle' => __('site.platform_admin'),
                'worksFor' => ['@id' => $organizationId],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $websiteId,
                'name' => 'Pixelfed Brasil',
                'url' => url('/'),
                'publisher' => ['@id' => $organizationId],
            ],
            [
                '@type' => 'AboutPage',
                '@id' => url('/about').'#webpage',
                'url' => url('/about'),
                'name' => __('site.about_title'),
                'description' => __('site.about_description'),
                'inLanguage' => str_replace('_', '-', app()->getLocale()),
                'isPartOf' => ['@id' => $websiteId],
                'mainEntity' => ['@id' => $organizationId],
            ],
        ],
    ];
@endphp
@extends('layouts.site')

@section('title', $brasil ? __('site.about_title') : __('About').' '.$siteName)
@section('description', $brasil ? __('site.about_description') : strip_tags((string) (config_cache('app.description') ?: $siteName)))
@section('canonical', url('/about'))

@section('head')
    @if ($brasil)
        <script type="application/ld+json">@json($schema)</script>
    @endif
@endsection

@section('content')
    @if ($brasil)
        <div class="grid grid-cols-1 gap-y-10 text-[15px] leading-[1.5] lg:grid-cols-[minmax(0,1fr)_380px] lg:grid-rows-[auto_1fr] lg:gap-x-16">
            <div class="contents">
                <header class="min-w-0 max-w-[720px] lg:col-start-1 lg:row-start-1">
                    <h1 class="font-display text-[34px] leading-[1.04] font-bold tracking-[-0.045em] text-balance sm:text-[48px]">{{ __('site.about_title') }}</h1>
                    <p class="mt-4 text-[19px] leading-[1.45] text-pretty text-mute">{{ __('site.about_journey') }}</p>
                </header>

                <aside class="min-w-0 self-start lg:sticky lg:top-8 lg:col-start-2 lg:row-start-1 lg:row-span-2" aria-label="Pixelfed Brasil">
                    <div class="overflow-hidden rounded-[28px] bg-tile">
                        <div class="h-[110px] overflow-hidden" style="background: linear-gradient(118deg, #ffb000 0%, #ff7725 14%, #ff5c34 26%, #eb0256 40%, #ff257e 50%, #a63fdb 62%, #0087ff 78%, #00fff0 90%, #03ff6e 100%)">
                            @if ($banner)
                                <img src="{{ $banner }}" alt="" class="size-full object-cover">
                            @endif
                        </div>
                        <div class="px-[22px] pb-[22px]">
                            <span class="-mt-[34px] flex size-[72px] items-center justify-center rounded-[22px] bg-bg">
                                <img src="/img/pixelfed_transparent.png" width="64" height="64" alt="" class="size-16 object-contain">
                            </span>
                            <h2 class="mt-3 font-display text-[26px] leading-[1.12] font-bold tracking-[-0.035em]">Pixelfed Brasil</h2>
                            <p class="mt-1 text-small text-mute">{{ config('pixelfed.domain.app') }}</p>
                            <dl class="mt-4">
                                <div class="flex justify-between gap-4 border-t border-line py-3">
                                    <dt class="text-mute">{{ __('site.localization') }}</dt>
                                    <dd class="font-semibold">Brasil</dd>
                                </div>
                                <div class="flex justify-between gap-4 border-t border-line py-3">
                                    <dt class="text-mute">Software</dt>
                                    <dd class="font-semibold">Pixelfed</dd>
                                </div>
                                <div class="flex justify-between gap-4 border-t border-line py-3">
                                    <dt class="text-mute">{{ __('site.history_2022_title') }}</dt>
                                    <dd class="font-semibold">2022</dd>
                                </div>
                            </dl>

                            <div class="border-t border-line pt-4">
                                <h3 class="font-semibold">{{ __('site.who_makes_pixelfed_brasil') }}</h3>
                                <p class="mt-2 text-small leading-[1.5] text-mute">{{ __('site.founder_intro') }}</p>
                                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-small font-semibold text-accent">
                                    <a href="{{ $felipeProfile }}">Felipe Mateus</a>
                                    <a href="{{ $pedroProfile }}">Pedro Havay</a>
                                    <a href="{{ $eduardoProfile }}">Eduardo Alves</a>
                                </div>
                            </div>

                            <div class="mt-5 border-t border-line pt-4">
                                <h3 class="font-semibold">{{ __('site.support_our_instance') }}</h3>
                                <p class="mt-2 text-small leading-[1.5] text-mute">{{ __('site.support_our_instance_text') }}</p>
                                <a href="/donate" class="mt-4 inline-flex h-12 w-full items-center justify-center rounded-full bg-ink px-6 text-[16px] font-semibold text-bg transition-colors hover:bg-[#ff6600] focus-visible:bg-[#ff6600]">{{ __('site.donate') }}</a>
                                <a href="https://apoia.se/pixelfedbrasil" target="_blank" rel="noopener noreferrer" class="mt-3 inline-block text-small font-semibold text-accent">Apoia.se/pixelfedbrasil</a>
                            </div>

                            <div class="mt-5 border-t border-line pt-4">
                                <h3 class="font-semibold">{{ __('site.contact_admins') }}</h3>
                                <div class="mt-2 flex flex-col gap-1 text-small font-semibold text-accent">
                                    <a href="/site/contact">{{ __('site.contact-us') }}</a>
                                    <a href="mailto:suporte@felipemateus.com">suporte@felipemateus.com</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>

                <article class="min-w-0 flex flex-col gap-10 text-[16px] leading-[1.6] text-ink-soft lg:col-start-1 lg:row-start-2">
                    <section aria-label="Pixelfed Brasil">
                        <p>{{ strip_tags(__('site.about_intro')) }}</p>
                    </section>

                    <section class="border-t border-line pt-7">
                        <h2 class="font-display text-[24px] leading-[1.12] font-bold tracking-[-0.035em] text-ink">{{ __('site.about_section_pixelfed_title') }}</h2>
                        <p class="mt-3">{{ __('site.about_section_pixelfed_text') }}</p>
                        <h2 class="mt-8 font-display text-[24px] leading-[1.12] font-bold tracking-[-0.035em] text-ink">{{ __('site.about_section_pixelfedbr_title') }}</h2>
                        <p class="mt-3">{{ strip_tags(__('site.about_section_pixelfedbr_text')) }}</p>
                    </section>

                    <section class="border-t border-line pt-7">
                        <h2 class="font-display text-[24px] leading-[1.12] font-bold tracking-[-0.035em] text-ink">{{ __('site.our_mission') }}</h2>
                        <p class="mt-3">{{ strip_tags(__('site.our_mission_text')) }}</p>
                    </section>

                    <section class="border-t border-line pt-7">
                        <h2 class="font-display text-[24px] leading-[1.12] font-bold tracking-[-0.035em] text-ink">{{ __('site.why_pixelfed_brasil') }}</h2>
                        <dl class="mt-4 grid gap-x-7 sm:grid-cols-2">
                            @foreach (['ethics', 'ads', 'data', 'local'] as $benefit)
                                <div class="border-t border-line py-4">
                                    <dt class="font-semibold text-ink">{{ __('site.benefit_'.$benefit.'_title') }}</dt>
                                    <dd class="mt-1 text-[15px] leading-[1.55]">{{ __('site.benefit_'.$benefit.'_text') }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>

                    <section class="border-t border-line pt-7">
                        <h2 class="font-display text-[24px] leading-[1.12] font-bold tracking-[-0.035em] text-ink">{{ __('site.manifest_history_badge') }}</h2>
                        <ol class="mt-4">
                            <li class="flex gap-5 border-t border-line py-4">
                                <span class="w-12 shrink-0 text-small font-bold text-mute">2022</span>
                                <div>
                                    <h3 class="font-semibold text-ink">{{ __('site.history_2022_title') }}</h3>
                                    <p class="mt-1 text-[15px]">{{ __('site.history_2022_text') }}</p>
                                </div>
                            </li>
                            <li class="flex gap-5 border-t border-line py-4">
                                <span class="w-12 shrink-0 text-small font-bold text-mute">2023</span>
                                <div>
                                    <h3 class="font-semibold text-ink">{{ __('site.history_2023_title') }}</h3>
                                    <p class="mt-1 text-[15px]">{{ __('site.history_2023_text') }}</p>
                                </div>
                            </li>
                            <li class="flex gap-5 border-t border-line py-4">
                                <span class="w-12 shrink-0 text-small font-bold text-mute">2025</span>
                                <div>
                                    <h3 class="font-semibold text-ink">{{ __('site.history_2025_title') }}</h3>
                                    <p class="mt-1 text-[15px]">{{ __('site.admins_joined_2025') }}</p>
                                </div>
                            </li>
                        </ol>
                        <h3 class="mt-4 font-semibold text-ink">{{ __('site.innovation_forks_title') }}</h3>
                        <p class="mt-2">{{ strip_tags(__('site.innovation_forks_text')) }}</p>
                    </section>

                    <section class="border-t border-line pt-7">
                        <h2 class="font-display text-[24px] leading-[1.12] font-bold tracking-[-0.035em] text-ink">{{ __('site.commitment_lgpd_title') }}</h2>
                        <p class="mt-3">{{ strip_tags(__('site.commitment_lgpd_text')) }}</p>
                        <p class="mt-3">{{ __('site.marco_civil_text') }}</p>
                        <p class="mt-4 text-small font-semibold text-mute">0% {{ __('site.tracking_algorithms') }} · 100% {{ __('site.chronological_order') }}</p>
                    </section>

                    <section class="border-t border-line pt-7">
                        <h2 class="font-display text-[24px] leading-[1.12] font-bold tracking-[-0.035em] text-ink">{{ __('site.not_what_we_are_title') }}</h2>
                        <p class="mt-3">{{ strip_tags(__('site.not_what_we_are_text')) }}</p>
                    </section>
                </article>
            </div>
        </div>
    @else
        <header class="max-w-[760px]">
            <h1 class="font-display text-[34px] leading-[1.04] font-bold tracking-[-0.045em] sm:text-[48px]">{{ __('About') }} {{ $siteName }}</h1>
            <p class="mt-4 text-[19px] leading-[1.45] text-mute">{{ strip_tags((string) (config_cache('app.description') ?: config_cache('app.short_description') ?: $siteName)) }}</p>
        </header>
    @endif
@endsection
