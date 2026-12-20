@extends('layouts.docs')

@section('bare', true)
@section('title', __('site.donate_title'))
@section('description', strip_tags(__('site.donate_intro')))
@section('lead', strip_tags(__('site.donate_intro')))

@section('content')
    <div class="rounded-[28px] bg-tile p-6 text-center sm:p-10">
        <img src="/img/pixelfed-icon-color.svg" width="80" height="80" class="mx-auto mb-5" alt="Pixelfed Brasil">
        <h2 class="font-display text-[26px] font-bold">Apoia.se/pixelfedbrasil</h2>
        <p class="mt-3 text-body-lg text-mute">{{ __('site.donate_monthly_help') }}</p>
        <a href="https://apoia.se/pixelfedbrasil" target="_blank" rel="noopener noreferrer" class="mt-6 inline-flex min-h-12 items-center justify-center rounded-full bg-ink px-7 text-[16px] font-semibold text-bg">
            {{ __('site.donate_button') }}
        </a>
        <p class="mt-4 text-small text-mute">{{ __('site.donate_redirect_notice') }}</p>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-3">
        <section class="rounded-2xl bg-tile p-5">
            <h2 class="font-semibold">{{ __('site.donate_server_title') }}</h2>
            <p class="mt-2 text-small text-mute">{{ __('site.donate_server_desc') }}</p>
        </section>
        <section class="rounded-2xl bg-tile p-5">
            <h2 class="font-semibold">{{ __('site.donate_storage_title') }}</h2>
            <p class="mt-2 text-small text-mute">{{ __('site.donate_storage_desc') }}</p>
        </section>
        <section class="rounded-2xl bg-tile p-5">
            <h2 class="font-semibold">{{ __('site.donate_maintenance_title') }}</h2>
            <p class="mt-2 text-small text-mute">{{ strip_tags(__('site.donate_maintenance_desc')) }}</p>
        </section>
    </div>
@endsection
