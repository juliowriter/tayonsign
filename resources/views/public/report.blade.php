@extends('layouts.app')
@section('content')
<div class="ss-mk ss-mk--page" style="max-width:640px">
    <h1 class="ss-title">{{ __('Report this email') }}</h1>
    @if ($done)
        <div class="alert alert-success"><i class="mdi mdi-check"></i> {{ __('Thank you. Our team will review it, and you will not get more emails from this sender.') }}</div>
    @else
        <p>{{ __('Tell us what is wrong with “:title” sent by :sender. Reports are reviewed by a person.', ['title' => $envelope->title, 'sender' => $envelope->senderLabel()]) }}</p>
        <form method="POST" action="{{ request()->fullUrl() }}" class="ss-card">
            @csrf
            @foreach (['spam' => __('Spam or unwanted'), 'phishing' => __('Phishing or a fake request'), 'fraud' => __('Fraud or scam'), 'unknown_sender' => __('I do not know the sender'), 'other' => __('Something else')] as $k => $label)
                <div class="custom-control custom-radio mb-1"><input type="radio" class="custom-control-input" id="r-{{ $k }}" name="reason" value="{{ $k }}" @checked(old('reason') === $k) required><label class="custom-control-label" for="r-{{ $k }}">{{ $label }}</label></div>
            @endforeach
            <textarea name="details" class="form-control mt-2" rows="3" maxlength="2000" placeholder="{{ __('Details (optional)') }}">{{ old('details') }}</textarea>
            @error('reason')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            @if (\App\Support\Turnstile::enabled())
                <div class="cf-turnstile mt-2" data-sitekey="{{ \App\Support\Turnstile::siteKey() }}" data-action="report"></div>
                @push('scripts')<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endpush
            @endif
            <button class="btn btn-danger mt-3" type="submit">{{ __('Send report') }}</button>
        </form>
    @endif
</div>
@endsection
