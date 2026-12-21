@extends('layouts.docs')

@section('title', __('site.opensource'))
@section('eyebrow', config('pixelfed.domain.app'))
@section('description', __('site.open_source_in_pixelfed'))

@section('content')
<div class="prose-doc">
    <p>{{ __('site.the_software_that_powers_this_website_is_called') }} <a href="https://pixelfed.org" rel="noopener">Pixelfed</a> {{ __('site.and_anyone_can') }} <a href="https://github.com/eufelipemateus/pixelfed-brasil" rel="noopener">{{ __('site.download') }}</a> {{ __('site.opensource.or') }} <a href="https://github.com/eufelipemateus/pixelfed-brasil" rel="noopener">{{ __('site.view') }}</a> {{ __('site.the_source_code_and_run_their_own_instance') }}</p>
    @if (config('pixelfed.brasil.enabled'))
        <p>{!! __('site.warning_fork') !!}</p>
    @endif
    @if (config('pixelfed.app_felipemateus'))
        @includeIf('felipemateus::partials.site.opensource')
    @endif
    <p>{{ __('site.opensource_server_version', ['version' => config('pixelfed.version')]) }}</p>

    <h2>{{ __('site.opensource_developers') }}</h2>
    <p>{{ __('site.opensource_api_intro') }} <a href="https://github.com/eufelipemateus/pixelfed-brasil" rel="noopener">{{ __('site.opensource_docs') }}</a> {{ __('site.opensource_api_outro') }}</p>
    @if ((bool) config_cache('pixelfed.oauth_enabled'))
        <p>{{ __('site.opensource_create_apps') }} <a href="/settings/developers">{{ __('site.opensource_developer_settings') }}</a>.</p>
    @endif
</div>
@endsection
