@extends('layouts.auth', ['title' => __('Open from Tayon')])

@section('content')
    <h4 class="text-center mt-3 mb-1 ss-auth-title">{{ __('We could not open TayonSign from Tayon') }}</h4>
    <div class="alert alert-warning mt-3">{{ $message }}</div>
    <a href="{{ $tayonUrl }}" class="btn btn-gradient-primary btn-round btn-block" rel="noreferrer">{{ __('Back to Tayon') }}</a>
    <p class="text-center text-muted mt-3 mb-0">
        <a href="{{ route('login') }}">{{ __('Sign in') }}</a> · <a href="{{ \App\Support\Seo::url('home') }}">{{ __('Back to TayonSign') }}</a>
    </p>
@endsection
