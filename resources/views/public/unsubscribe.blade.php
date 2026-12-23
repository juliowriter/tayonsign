@extends('layouts.app')
@section('content')
<div class="ss-mk ss-mk--page" style="max-width:640px">
    <h1 class="ss-title">{{ __('Stop these emails') }}</h1>
    @if ($done === 'undone')
        <div class="alert alert-success"><i class="mdi mdi-check"></i> {{ __('Done. You will receive signing requests from this sender again.') }}</div>
    @elseif ($done || $suppressed)
        <div class="alert alert-success"><i class="mdi mdi-check"></i> {{ __('Done. You will not receive signing requests from this sender through TayonSign anymore.') }}</div>
        <form method="POST" action="{{ request()->fullUrl() }}">
            @csrf
            <input type="hidden" name="undo" value="1">
            <button class="btn btn-outline-secondary btn-sm" type="submit">{{ __('Changed your mind? Receive them again') }}</button>
        </form>
    @else
        <p>{{ __('You will no longer receive signing requests or reminders from :sender through TayonSign at :email.', ['sender' => $envelope->senderLabel(), 'email' => $recipient->email]) }}</p>
        <form method="POST" action="{{ request()->fullUrl() }}" class="ss-card">
            @csrf
            <div class="custom-control custom-checkbox mb-3"><input type="checkbox" class="custom-control-input" id="all" name="all" value="1"><label class="custom-control-label" for="all">{{ __('Block requests from every TayonSign sender') }}</label></div>
            <button class="btn btn-primary" type="submit">{{ __('Confirm') }}</button>
        </form>
    @endif
</div>
@endsection
