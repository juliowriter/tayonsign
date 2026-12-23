@extends('layouts.app')
@php
    $c = trans("marketing.pages.$page");
    $icons = ['how' => 'mdi-shield-check-outline', 'legal' => 'mdi-scale-balance', 'security' => 'mdi-shield-lock-outline', 'terms' => 'mdi-file-document-outline', 'disclosure' => 'mdi-file-certificate-outline'];
@endphp
@section('content')
    <div class="ss-mk ss-mk--page">
        <nav class="ss-mk-crumbs" aria-label="breadcrumb"><a href="{{ \App\Support\Seo::url('home') }}">{{ trans('marketing.app_name') }}</a> <i class="mdi mdi-chevron-right"></i> <span>{{ \App\Support\Seo::label($page) }}</span></nav>
        <header class="ss-hero">
            <div class="ss-hero-icon"><i class="mdi {{ $icons[$page] ?? 'mdi-information-outline' }}"></i></div>
            <div>
                <h1 class="ss-title">{{ $c['h1'] }}</h1>
                <p class="ss-subtitle ss-mk-lead">{{ $c['intro'] }}</p>
                @if (! empty($c['updated']))<p class="ss-hint mb-0">{{ $c['updated'] }}</p>@endif
            </div>
        </header>

        <div class="ss-mk-article">
            @if ($page === 'disclosure')
                <section class="ss-mk-section ss-disclosure">{!! \App\Models\Disclosure::current()->html() !!}</section>
            @endif
            @foreach ($c['sections'] ?? [] as $sec)
                <section class="ss-mk-section">
                    <h2 class="ss-mk-h2">{{ $sec['h'] }}</h2>
                    @foreach ($sec['p'] ?? [] as $p)<p>{{ $p }}</p>@endforeach
                    @if (! empty($sec['list']))<ul>@foreach ($sec['list'] as $li)<li>{{ $li }}</li>@endforeach</ul>@endif
                </section>
            @endforeach
            @if ($page === 'security')
                <p><a class="btn btn-outline-primary btn-sm" href="{{ route('trust.ca') }}"><i class="mdi mdi-certificate-outline"></i> {{ __('Download the TayonSign CA certificate') }}</a></p>
            @endif
        </div>

        @include('marketing.partials.faq', ['faq' => \App\Support\Seo::faq($page)])

        <section class="ss-mk-section ss-mk-cta">
            <h2 class="ss-mk-h2">{{ trans('marketing.home.cta_title') }}</h2>
            <a href="{{ \App\Support\Seo::url('home') }}" class="btn btn-primary px-4"><i class="mdi mdi-file-upload-outline"></i> {{ trans('marketing.common.try') }}</a>
        </section>

        @include('marketing.partials.related', ['page' => $page])
    </div>
@endsection
