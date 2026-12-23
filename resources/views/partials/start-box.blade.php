{{-- The "upload a PDF to start" box used on the home page and the use-case pages. --}}
@php $hero = $hero ?? true; @endphp
<div class="ss-start" id="start" x-data="ssUploader({ url: @js(route('envelopes.create')), maxBytes: {{ config('simplesign.uploads.max_mb') * 1048576 }},
        texts: { type: @js(__('Only PDF files can be uploaded.')), size: @js(__('The file is larger than :n MB.', ['n' => config('simplesign.uploads.max_mb')])), failed: @js(__('The upload failed. Try again.')), slow: @js(__('Too many uploads. Wait a minute and try again.')) } })"
     x-on:dragover.window.prevent x-on:drop.window.prevent="over = false; addFiles($event.dataTransfer.files)">
    @once @push('scripts')<script src="{{ asset('js/simplesign.js') }}?v={{ config('app.asset_version') }}"></script>@endpush @endonce
    @if ($hero)
        <header class="ss-hero">
            <div class="ss-hero-icon"><i class="mdi mdi-draw"></i></div>
            <div>
                <h1 class="ss-title">{{ trans('marketing.home.h1') }}</h1>
                <p class="ss-subtitle ss-mk-lead">{{ trans('marketing.home.lead') }}</p>
            </div>
        </header>
    @endif
    <div class="ss-card ss-start-card">
        <label class="ss-drop" :class="{ 'is-over': over }" x-on:dragenter.prevent="over = true" x-on:dragover.prevent="over = true" x-on:dragleave.prevent="over = false" x-on:drop.prevent.stop="over = false; addFiles($event.dataTransfer.files)">
            <input type="file" class="d-none" accept="application/pdf,.pdf" x-on:change="addFiles($event.target.files); $event.target.value = ''">
            <i class="mdi mdi-file-upload-outline"></i>
            <strong>{{ __('Drop a PDF here, or click to choose') }}</strong>
            <span class="ss-hint">{{ __('Free. No account needed. Up to :mb MB and :p pages.', ['mb' => config('simplesign.uploads.max_mb'), 'p' => config('simplesign.uploads.max_pages')]) }}</span>
        </label>
        @include('partials.upload-progress')
        <ul class="ss-start-points">
            <li><i class="mdi mdi-account-multiple-outline"></i> {{ __('Multiple signers, in order or all at once') }}</li>
            <li><i class="mdi mdi-shield-lock-outline"></i> {{ __('Encrypted, sealed and time-stamped') }}</li>
            <li><i class="mdi mdi-check-decagram"></i> {{ __('Verification ID on every completed document') }}</li>
        </ul>
        @auth
            @if (auth()->user()->templates()->exists())
                <p class="mb-0 mt-2 text-center"><a href="{{ route('templates.index') }}"><i class="mdi mdi-content-save-outline"></i> {{ __('Start from a template') }}</a></p>
            @endif
        @endauth
    </div>
</div>
