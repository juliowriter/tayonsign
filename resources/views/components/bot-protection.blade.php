{{-- Inside a Livewire form using App\Livewire\Concerns\ProtectsForm: honeypot + Turnstile widget. --}}
@props(['action' => 'form'])
<div class="ss-hp" aria-hidden="true">
    <label for="hp-website-{{ $action }}">Website</label>
    <input id="hp-website-{{ $action }}" type="text" name="website" tabindex="-1" autocomplete="off" wire:model="website">
</div>
{{-- shown until this browser passes once (HumanCheck), so it never runs twice in a session --}}
@if (\App\Support\HumanCheck::required())
    <div wire:ignore wire:key="turnstile-{{ $action }}" class="ss-turnstile" x-data="ssTurnstile(@js(\App\Support\Turnstile::siteKey()), @js($action), (t) => $wire.set('turnstileToken', t, false))"
         x-on:turnstile-reset.window="reset()"><div class="ss-turnstile-box"></div><div class="ss-turnstile-wait" role="status" aria-live="polite" style="display:none"></div></div>
@endif
