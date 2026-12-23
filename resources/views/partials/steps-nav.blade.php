{{-- $step: current step key --}}
@php
    $steps = ['documents' => [__('Documents'), 'mdi-file-pdf-box'], 'recipients' => [__('Recipients'), 'mdi-account-multiple-plus-outline'], 'fields' => [__('Fields'), 'mdi-draw'], 'send' => [__('Review & send'), 'mdi-send']];
    $keys = array_keys($steps);
@endphp
<nav class="ss-steps" aria-label="{{ __('Steps') }}">
    @foreach ($steps as $k => [$label, $icon])
        <button type="button" wire:click="goTo('{{ $k }}')" class="ss-step {{ $step === $k ? 'is-active' : '' }} {{ array_search($k, $keys) < array_search($step, $keys) ? 'is-done' : '' }}">
            <span class="ss-step-num">{{ $loop->iteration }}</span><i class="mdi {{ $icon }} d-none d-md-inline"></i> <span>{{ $label }}</span>
        </button>
    @endforeach
</nav>
