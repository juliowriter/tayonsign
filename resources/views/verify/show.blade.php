@extends('layouts.app')
@section('content')
@once @push('scripts')<script src="{{ asset('js/simplesign.js') }}?v={{ config('app.asset_version') }}"></script>@endpush @endonce
<div class="ss-mk ss-mk--page">
    <nav class="ss-mk-crumbs" aria-label="breadcrumb"><a href="{{ \App\Support\Seo::url('verify') }}">{{ \App\Support\Seo::label('verify') }}</a> <i class="mdi mdi-chevron-right"></i> <span class="ss-mono">{{ $id }}</span></nav>

    @if (! $envelope)
        <div class="ss-card ss-verify-result is-bad">
            <i class="mdi mdi-close-octagon-outline"></i>
            <div>
                <h1 class="ss-title">{{ __('No document with this verification ID') }}</h1>
                <p class="mb-2">{{ __('We could not find a document with the ID :id. Check it for typos (it has 10 letters and numbers). A document that shows an ID we cannot find was not issued by TayonSign.', ['id' => $id]) }}</p>
                <a href="{{ \App\Support\Seo::url('verify') }}" class="btn btn-outline-primary btn-sm">{{ __('Try another ID') }}</a>
            </div>
        </div>
    @else
        @php
            $status = $envelope->status;
            $completed = $envelope->isCompleted();
            $seal = $envelope->seal_info ?? [];
            $signers = $envelope->recipients->where('role', 'signer');
        @endphp
        <div class="ss-card ss-verify-result {{ $completed ? 'is-ok' : 'is-warn' }}">
            <i class="mdi {{ $completed ? 'mdi-check-decagram' : 'mdi-progress-clock' }}"></i>
            <div>
                <h1 class="ss-title">{{ $completed ? __('Issued by TayonSign and completed') : __('Issued by TayonSign, not completed') }}</h1>
                <p class="mb-0">{{ $completed
                    ? __('All :n signer(s) signed “:title”. Completed on :date UTC.', ['n' => $signers->count(), 'title' => $envelope->title, 'date' => $envelope->completed_at->utc()->format('M j, Y H:i:s')])
                    : __('This signing request exists but is :status. A document from this request is not a completed, signed record.', ['status' => mb_strtolower($envelope->statusLabel())]) }}</p>
            </div>
        </div>

        @if ($completed)
            <div class="ss-card" x-data="ssVerify({ final: @js($envelope->final_sha256), certificate: @js($envelope->certificate_sha256), originals: @js(collect($hashes['originals'])->pluck('sha256')->merge(collect($hashes['originals'])->pluck('upload'))->filter()->values()) })">
                <h2 class="ss-card-title"><i class="mdi mdi-file-search-outline text-primary"></i> {{ __('Check your copy') }}</h2>
                <p class="ss-muted small">{{ __('Drop the PDF you received. It is checked in your browser and never uploaded.') }}</p>
                <label class="ss-drop ss-drop--compact" :class="{ 'is-over': over }" x-on:dragenter.prevent="over = true" x-on:dragover.prevent="over = true" x-on:dragleave.prevent="over = false" x-on:drop.prevent="over = false; check($event.dataTransfer.files[0])">
                    <input type="file" class="d-none" accept="application/pdf,.pdf" x-on:change="check($event.target.files[0]); $event.target.value = ''">
                    <i class="mdi mdi-file-check-outline"></i> <strong>{{ __('Drop the PDF here, or click to choose') }}</strong>
                </label>
                <div x-show="busy" class="ss-muted mt-2"><i class="mdi mdi-loading mdi-spin"></i> {{ __('Computing SHA-256…') }}</div>
                <template x-if="result === 'final'"><div class="alert alert-success mt-2 mb-0"><i class="mdi mdi-check-circle"></i> <strong>{{ __('Exact match: this is the signed document.') }}</strong> <span x-text="name"></span> {{ __('is byte-for-byte identical to the completed, sealed PDF.') }}</div></template>
                <template x-if="result === 'certificate'"><div class="alert alert-success mt-2 mb-0"><i class="mdi mdi-check-circle"></i> <strong>{{ __('Exact match: this is the authentic Certificate of Completion.') }}</strong></div></template>
                <template x-if="result === 'original'"><div class="alert alert-info mt-2 mb-0"><i class="mdi mdi-information"></i> {{ __('This is the original document as it was sent for signature, before it was signed. It is not the signed record.') }}</div></template>
                <template x-if="result === 'nomatch'"><div class="alert alert-danger mt-2 mb-0"><i class="mdi mdi-alert-circle"></i> <strong>{{ __('No match.') }}</strong> {{ __('This file is not the signed document of this record. Any change, even re-saving or printing to PDF, changes the file. Ask the sender for the original signed PDF.') }}<div class="ss-mono small mt-1" x-text="'SHA-256 ' + hash"></div></div></template>
                <template x-if="result === 'error'"><div class="alert alert-warning mt-2 mb-0">{{ __('This browser cannot compute the hash. Compare the SHA-256 below manually.') }}</div></template>
            </div>
        @endif

        <div class="row">
            <div class="col-lg-7">
                <div class="ss-card">
                    <h2 class="ss-card-title"><i class="mdi mdi-account-check-outline text-primary"></i> {{ __('Signature record') }}</h2>
                    <dl class="ss-dl">
                        <dt>{{ __('Verification ID') }}</dt><dd class="ss-mono">{{ $envelope->verification_id }}</dd>
                        <dt>{{ __('Document') }}</dt><dd>{{ $envelope->title }} · {{ trans_choice(':n page|:n pages', $envelope->documents->sum('pages'), ['n' => $envelope->documents->sum('pages')]) }}</dd>
                        <dt>{{ __('Sent by') }}</dt><dd>{{ $envelope->senderLabel() }} · {{ $mask((string) $envelope->ownerEmail()) }}</dd>
                        <dt>{{ __('Sent') }}</dt><dd>{{ $envelope->sent_at?->utc()->format('M j, Y H:i:s') }} UTC</dd>
                        @if ($completed)<dt>{{ __('Completed') }}</dt><dd>{{ $envelope->completed_at->utc()->format('M j, Y H:i:s') }} UTC</dd>@endif
                    </dl>
                    <ul class="ss-verify-signers">
                        @foreach ($signers as $r)
                            <li><i class="mdi {{ $r->status === 'signed' ? 'mdi-check-circle text-success' : 'mdi-clock-outline ss-muted' }}"></i>
                                <strong>{{ $r->name }}</strong> <span class="ss-muted">{{ $mask($r->email) }}</span>
                                <div class="small ss-muted">{{ $r->status === 'signed' ? __('Signed :d UTC', ['d' => $r->signed_at->utc()->format('M j, Y H:i:s')]) : $r->statusLabel() }}
                                    · {{ $r->auth === 'email_otp' ? __('email + access code') : __('email link') }}</div></li>
                        @endforeach
                    </ul>
                </div>
                @if ($envelope->isPurged())
                    <div class="alert alert-secondary"><i class="mdi mdi-archive-outline"></i> {{ __('The owner deleted the files on :d. This record (hashes and audit trail) is kept so copies can still be verified.', ['d' => $envelope->purged_at->format('M j, Y')]) }}</div>
                @endif
            </div>
            <div class="col-lg-5">
                <div class="ss-card">
                    <h2 class="ss-card-title"><i class="mdi mdi-shield-check-outline text-primary"></i> {{ __('Integrity checks') }}</h2>
                    <ul class="ss-checks">
                        <li class="{{ $chain['ok'] ? 'is-ok' : 'is-bad' }}"><i class="mdi {{ $chain['ok'] ? 'mdi-check' : 'mdi-close' }}"></i> {{ $chain['ok'] ? __('Audit trail intact: :n events, hash chain verified now', ['n' => $chain['events']]) : __('Audit trail failed verification') }}</li>
                        @if ($completed)
                            <li class="{{ ! empty($seal['signed']) ? 'is-ok' : 'is-warn' }}"><i class="mdi {{ ! empty($seal['signed']) ? 'mdi-check' : 'mdi-minus' }}"></i> {{ ! empty($seal['signed']) ? __('Sealed with the TayonSign document certificate (PAdES)') : __('No cryptographic seal (hash record only)') }}</li>
                            @if (! empty($seal['timestamp']))<li class="is-ok"><i class="mdi mdi-check"></i> {{ __('Trusted timestamp: :t', ['t' => \Illuminate\Support\Carbon::parse($seal['timestamp'])->utc()->format('M j, Y H:i:s').' UTC']) }}<div class="ss-hint">{{ $seal['timestamp_tsa'] ?? '' }}</div></li>@endif
                            <li class="is-ok"><i class="mdi mdi-check"></i> {{ __('Certificate of Completion on record') }}</li>
                        @endif
                    </ul>
                    @if ($completed)
                        <div class="ss-hashes">
                            <div class="ss-fe-label">{{ __('Signed PDF SHA-256') }}</div><div class="ss-mono small">{{ $envelope->final_sha256 }}</div>
                            <div class="ss-fe-label mt-2">{{ __('Certificate SHA-256') }}</div><div class="ss-mono small">{{ $envelope->certificate_sha256 }}</div>
                        </div>
                    @endif
                    <p class="ss-hint mt-3 mb-0">{{ __('In a PDF reader, the signature panel shows the TayonSign seal. Readers show it as “unknown” until you trust our certificate:') }} <a href="{{ route('trust.ca') }}">{{ __('download the TayonSign CA') }}</a> · <a href="{{ \App\Support\Seo::url('security') }}">{{ __('how this works') }}</a></p>
                </div>
                @if ($completed && ! $envelope->isPurged())
                    <div class="ss-card">
                        <h2 class="ss-card-title"><i class="mdi mdi-email-fast-outline text-primary"></i> {{ __('Need your copy again?') }}</h2>
                        @if (session('copy_sent'))
                            <p class="text-success mb-0">{{ session('copy_sent') }}</p>
                        @else
                            <form method="POST" action="{{ route('verify.copy', $envelope->verification_id) }}" class="input-group input-group-sm">
                                @csrf
                                <input type="email" name="email" class="form-control" placeholder="{{ __('Your email') }}" required>
                                <div class="input-group-append"><button class="btn btn-outline-primary" type="submit">{{ __('Email me a link') }}</button></div>
                            </form>
                            <p class="ss-hint mt-1 mb-0">{{ __('Only signers and copy recipients of this document receive a link.') }}</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        <p class="ss-hint">{{ trans('marketing.common.disclaimer') }}</p>
    @endif
</div>
@endsection
