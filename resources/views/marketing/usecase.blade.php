@extends('layouts.app')
@php
    $c = trans("marketing.pages.$page");
    $icons = ['real_estate' => 'mdi-home-city-outline', 'contracts' => 'mdi-briefcase-outline', 'hr' => 'mdi-account-tie-outline', 'small_business' => 'mdi-store-outline'];
@endphp
@section('content')
    <nav class="ss-mk-crumbs" aria-label="breadcrumb"><a href="{{ \App\Support\Seo::url('home') }}">{{ trans('marketing.app_name') }}</a> <i class="mdi mdi-chevron-right"></i> <span>{{ \App\Support\Seo::label($page) }}</span></nav>
    <header class="ss-hero">
        <div class="ss-hero-icon"><i class="mdi {{ $icons[$page] ?? 'mdi-draw' }}"></i></div>
        <div>
            <h1 class="ss-title">{{ $c['h1'] }}</h1>
            <p class="ss-subtitle ss-mk-lead">{{ $c['intro'] }}</p>
        </div>
    </header>

    @include('partials.start-box', ['hero' => false])

    <div class="ss-mk">
        @include('marketing.partials.steps', ['title' => $c['steps_title'], 'steps' => $c['steps']])

        <section class="ss-mk-section ss-mk-article">
            <h2 class="ss-mk-h2">{{ $c['body_title'] }}</h2>
            @foreach ($c['body'] as $p)<p>{{ $p }}</p>@endforeach
        </section>

        @if (! empty($c['notes']))
            <section class="ss-mk-section ss-mk-note">
                <h2 class="ss-mk-h2"><i class="mdi mdi-alert-circle-outline"></i> {{ $c['notes_title'] }}</h2>
                <ul>@foreach ($c['notes'] as $n)<li>{{ $n }}</li>@endforeach</ul>
            </section>
        @endif

        <p><a href="{{ \App\Support\Seo::url('legal') }}">{{ trans('marketing.common.read_legal') }} <i class="mdi mdi-arrow-right"></i></a></p>

        @include('marketing.partials.faq', ['faq' => \App\Support\Seo::faq($page)])

        @include('marketing.partials.related', ['page' => $page])
    </div>
@endsection
