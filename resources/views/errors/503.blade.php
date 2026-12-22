@extends('errors.layout')

@php
    $header = config('instance.page.503.header');
    $body = config('instance.page.503.body');
@endphp

@section('lang', 'pt-BR')
@section('hide-footer', 'true')
@section('code', '503 · Em manutenção')
@section('title', 'Em manutenção')
@section('heading'){!! $header ?: 'Voltamos em breve' !!}@endsection
@section('message'){!! $body ?: 'Estamos em manutenção. Por favor, tente novamente mais tarde.' !!}@endsection

@section('head')
    <style>
        main { max-width: 480px; }
        .maintenance-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 72px;
            height: 72px;
            margin: 0 auto 24px;
            border: 1px solid var(--line);
            border-radius: 24px;
            background: var(--tile);
            color: var(--ink);
        }
        button.button { border: 0; cursor: pointer; font-family: inherit; }
        button.button:hover { opacity: 0.88; }
        button.button:focus-visible { outline: 2px solid var(--accent); outline-offset: 4px; }
    </style>
@endsection

@section('illustration')
    <div class="maintenance-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0L21.5 5.5a6 6 0 0 1-7.9 7.9l-7.4 7.4a2.1 2.1 0 0 1-3-3l7.4-7.4a6 6 0 0 1 7.9-7.9z"/>
        </svg>
    </div>
@endsection

@section('actions')
    <button type="button" class="button primary" onclick="window.location.reload()">Tentar novamente</button>
@endsection
