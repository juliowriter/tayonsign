@extends('layouts.app')
@php $c = trans('marketing.pages.verify'); @endphp
@section('content')
    <div class="ss-mk ss-mk--page">
        <header class="ss-hero">
            <div class="ss-hero-icon"><i class="mdi mdi-check-decagram"></i></div>
            <div>
                <h1 class="ss-title">{{ $c['h1'] }}</h1>
                <p class="ss-subtitle ss-mk-lead">{{ $c['intro'] }}</p>
            </div>
        </header>
        <div class="ss-card ss-verify-box">
            <form method="POST" action="{{ route('verify.lookup') }}">
                @csrf
                <label class="ss-label" for="vid">{{ $c['label'] }}</label>
                <div class="input-group input-group-lg">
                    <input id="vid" name="id" type="text" class="form-control ss-mono text-uppercase" maxlength="14" placeholder="7K3M9QX2HT" autocomplete="off" required>
                    <div class="input-group-append"><button class="btn btn-primary" type="submit"><i class="mdi mdi-magnify"></i> {{ $c['button'] }}</button></div>
                </div>
                @if (session('verify_error'))<div class="text-danger mt-2">{{ session('verify_error') }}</div>@endif
                <p class="ss-hint mt-2 mb-0">{{ $c['hint'] }}</p>
            </form>
        </div>
        <div class="ss-mk-article">
            @foreach ($c['sections'] as $sec)
                <section class="ss-mk-section">
                    <h2 class="ss-mk-h2">{{ $sec['h'] }}</h2>
                    @foreach ($sec['p'] ?? [] as $p)<p>{{ $p }}</p>@endforeach
                    @if (! empty($sec['list']))<ul>@foreach ($sec['list'] as $li)<li>{{ $li }}</li>@endforeach</ul>@endif
                </section>
            @endforeach
        </div>
        @include('marketing.partials.faq', ['faq' => \App\Support\Seo::faq('verify')])
        @include('marketing.partials.related', ['page' => 'verify'])
    </div>
@endsection
