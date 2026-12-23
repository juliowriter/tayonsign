<div @if ($finalizing || $envelope->isOpen()) wire:poll.10s @endif>
    <header class="ss-page-head">
        <div>
            <a href="{{ route('envelopes.index') }}" class="ss-muted small"><i class="mdi mdi-arrow-left"></i> {{ __('My documents') }}</a>
            <h1 class="ss-title mb-1">{{ $envelope->title }}</h1>
            <span class="badge badge-{{ $envelope->statusClass() }}">{{ $finalizing ? __('Finalizing…') : $envelope->statusLabel() }}</span>
            @if ($envelope->verification_id)<span class="ss-muted small ml-2">{{ __('Verification ID') }} <strong class="ss-mono">{{ $envelope->verification_id }}</strong></span>@endif
        </div>
        @if ($envelope->isCompleted() && ! $envelope->isPurged())
            <div class="d-flex flex-wrap" style="gap:.5rem">
                <a class="btn btn-primary" href="{{ route('envelopes.download', [$envelope, 'final']) }}"><i class="mdi mdi-download"></i> {{ __('Signed PDF') }}</a>
                <a class="btn btn-outline-primary" href="{{ route('envelopes.download', [$envelope, 'certificate']) }}"><i class="mdi mdi-file-certificate-outline"></i> {{ __('Certificate') }}</a>
            </div>
        @endif
    </header>

    @if ($me && $envelope->isOpen())
        @if (in_array($me->status, ['sent', 'viewed'], true))
            <div class="ss-card ss-yourturn">
                <i class="mdi mdi-draw"></i>
                <div class="flex-grow-1"><strong>{{ __('Your signature is needed') }}</strong>
                    <div class="small ss-muted">{{ __('You are also a signer of this document.') }}</div></div>
                <button type="button" class="btn btn-primary" wire:click="signNow" wire:loading.attr="disabled"><i class="mdi mdi-draw"></i> {{ __('Sign now') }}</button>
            </div>
        @elseif ($me->status === 'pending')
            <div class="alert alert-info"><i class="mdi mdi-format-list-numbered"></i>
                {{ __('You are signer :n of :t. You can sign after :names signed; we will email you, and a Sign now button will appear here.', ['n' => $me->routing_order, 't' => $envelope->signers->count(), 'names' => implode(', ', $waitingFor)]) }}</div>
        @endif
    @endif
    @if ($envelope->isOpen() && $envelope->signers->whereIn('status', ['sent', 'viewed'])->isNotEmpty())
        <div class="alert alert-warning ss-spam-tip"><i class="mdi mdi-email-alert-outline"></i>
            {{ __('Signers have not received the email? Ask them to check their spam or junk folder for a message from :from, and to mark it as “not spam”. You can also resend it with Remind.', ['from' => config('services.rexset.from')]) }}</div>
    @endif
        @if ($envelope->status === 'held')
        <div class="alert alert-warning"><i class="mdi mdi-shield-alert-outline"></i> {{ __('This document is paused for a quick review by our team before it is emailed. You will get an email when it is sent.') }}</div>
    @endif
    @if ($finalizing)
        <div class="alert alert-info"><i class="mdi mdi-loading mdi-spin"></i> {{ __('Everyone has signed. We are sealing and time-stamping the document; this takes a few seconds.') }}</div>
    @endif
    @if ($envelope->delete_requested_at && ! $envelope->isPurged())
        <div class="alert alert-danger d-flex justify-content-between align-items-center flex-wrap"><span><i class="mdi mdi-delete-clock-outline"></i> {{ __('Scheduled for deletion on :date. Everyone involved was told.', ['date' => $envelope->purge_after?->format('M j, Y')]) }}</span>
            <button type="button" class="btn btn-sm btn-light" wire:click="cancelDelete">{{ __('Keep it') }}</button></div>
    @endif
    @if ($envelope->isPurged())
        <div class="alert alert-secondary"><i class="mdi mdi-archive-outline"></i> {{ __('The files were deleted on :date. The record of the signing (hashes and audit trail) is kept so it can still be verified.', ['date' => $envelope->purged_at->format('M j, Y')]) }}</div>
    @endif

    <div class="row">
        <div class="col-lg-7">
            <div class="ss-card">
                <h2 class="ss-card-title"><i class="mdi mdi-account-multiple-outline text-primary"></i> {{ __('Recipients') }}
                    <span class="ss-muted small font-weight-normal">· {{ $envelope->routing === 'parallel' ? __('All at once') : __('In order') }}</span></h2>
                <ol class="ss-progress-list">
                    @foreach ($envelope->recipients as $r)
                        <li class="is-{{ $r->status }}" style="--c: {{ $r->colorHex() }}">
                            <span class="ss-avatar">{{ mb_strtoupper(mb_substr($r->name, 0, 1)) }}</span>
                            <div class="flex-grow-1">
                                <strong>{{ $r->name }}</strong> <span class="ss-muted">{{ $r->email }}</span>
                                <div class="small">
                                    <span class="badge badge-{{ ['signed' => 'success', 'declined' => 'danger', 'viewed' => 'info', 'sent' => 'primary'][$r->status] ?? 'light' }}">{{ $r->statusLabel() }}</span>
                                    @if ($r->signed_at) <span class="ss-muted">{{ $r->signed_at->timezone('UTC')->format('M j, Y H:i') }} UTC</span>
                                    @elseif ($r->viewed_at) <span class="ss-muted">{{ __('opened :t', ['t' => $r->viewed_at->diffForHumans()]) }}</span>
                                    @elseif ($r->sent_at && $r->role === 'signer') <span class="ss-muted">{{ __('emailed :t', ['t' => $r->sent_at->diffForHumans()]) }}</span>@endif
                                    @if ($r->auth === 'email_otp')<span class="ss-muted">· <i class="mdi mdi-shield-key-outline"></i> {{ __('access code') }}</span>@endif
                                    @if ($r->decline_reason)<div class="text-danger">“{{ $r->decline_reason }}”</div>@endif
                                </div>
                            </div>
                            @if ($envelope->isOpen() && in_array($r->status, ['sent', 'viewed'], true))
                                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="remind('{{ $r->uuid }}')"><i class="mdi mdi-bell-ring-outline"></i> {{ __('Remind') }}</button>
                            @endif
                        </li>
                    @endforeach
                </ol>
                @if ($envelope->expires_at && $envelope->isOpen())<p class="ss-hint mb-0">{{ __('Expires on :date.', ['date' => $envelope->expires_at->format('M j, Y')]) }}</p>@endif
            </div>

            <div class="ss-card">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <h2 class="ss-card-title mb-0"><i class="mdi mdi-timeline-clock-outline text-primary"></i> {{ __('Audit trail') }}</h2>
                    <span class="small {{ $chain['ok'] ? 'text-success' : 'text-danger' }}"><i class="mdi {{ $chain['ok'] ? 'mdi-link-variant' : 'mdi-link-variant-off' }}"></i> {{ $chain['ok'] ? __('Hash chain intact (:n events)', ['n' => $chain['events']]) : __('Hash chain broken') }}</span>
                </div>
                <ul class="ss-timeline">
                    @foreach ($events as $ev)
                        <li>
                            <span class="ss-timeline-time">{{ \Illuminate\Support\Carbon::parse($ev->getRawOriginal('occurred_at'), 'UTC')->format('M j, H:i:s') }} UTC</span>
                            <strong>{{ $text->label($ev->event) }}</strong>
                            <span class="ss-muted">· {{ $ev->actor_type === 'recipient' ? $ev->actor_label : ($ev->actor_type === 'system' ? 'TayonSign' : ($ev->actor_type === 'admin' ? __('Administrator') : __('You'))) }}</span>
                            @if ($d = $text->detail($ev))<div class="ss-muted small">{{ $d }}</div>@endif
                            @if ($ev->ip)<div class="ss-muted small">IP {{ $ev->ip }}</div>@endif
                        </li>
                    @endforeach
                </ul>
                <a class="btn btn-sm btn-link px-0" href="{{ route('envelopes.download', [$envelope, 'audit']) }}"><i class="mdi mdi-code-json"></i> {{ __('Download the full audit trail (JSON)') }}</a>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="ss-card">
                <h2 class="ss-card-title"><i class="mdi mdi-file-pdf-box text-primary"></i> {{ __('Documents') }}</h2>
                <ul class="ss-doclist">
                    @foreach ($envelope->documents as $d)
                        <li><i class="mdi mdi-file-pdf-box"></i><div class="ss-doclist-name">{{ $d->name }} <span class="ss-muted">· {{ trans_choice(':n page|:n pages', $d->pages, ['n' => $d->pages]) }}</span>
                            <div class="ss-mono ss-muted small" title="SHA-256">{{ substr($d->sha256, 0, 24) }}…</div></div>
                            @if ($d->path)<a class="btn btn-sm btn-link" href="{{ route('envelopes.document', [$envelope, $d->uuid]) }}" target="_blank"><i class="mdi mdi-open-in-new"></i></a>@endif</li>
                    @endforeach
                </ul>
            </div>

            @if ($envelope->isCompleted())
                <div class="ss-card">
                    <h2 class="ss-card-title"><i class="mdi mdi-check-decagram text-success"></i> {{ __('Verification') }}</h2>
                    <p class="small mb-2">{{ __('Anyone with the document can check it at:') }}</p>
                    <div class="input-group input-group-sm mb-2">
                        <input type="text" class="form-control ss-mono" readonly value="{{ $envelope->verifyUrl() }}">
                        <div class="input-group-append"><button class="btn btn-outline-secondary" type="button" onclick="ssCopy(@js($envelope->verifyUrl()), @js(__('Copied')))"><i class="mdi mdi-content-copy"></i></button></div>
                    </div>
                    <dl class="ss-dl small">
                        <dt>{{ __('Completed') }}</dt><dd>{{ $envelope->completed_at->timezone('UTC')->format('M j, Y H:i:s') }} UTC</dd>
                        <dt>{{ __('Signed PDF SHA-256') }}</dt><dd class="ss-mono">{{ $envelope->final_sha256 }}</dd>
                        @if (! empty($envelope->seal_info['timestamp']))<dt>{{ __('Trusted timestamp') }}</dt><dd>{{ $envelope->seal_info['timestamp'] }}</dd>@endif
                    </dl>
                    @if ($envelope->tayon_connection_id)
                        <p class="small mb-0"><i class="mdi mdi-account-box-outline"></i> Tayon CRM:
                            @if ($envelope->tayon_push_status === 'done') <span class="text-success">{{ __('saved to :n contact(s)', ['n' => count($envelope->tayon_push_info['contacts'] ?? [])]) }}</span>
                            @elseif ($envelope->tayon_push_status === 'failed') <span class="text-danger">{{ $envelope->tayon_push_info['error'] ?? __('failed') }}</span> @if (($envelope->tayon_push_info['kind'] ?? '') !== 'disconnected')<button class="btn btn-sm btn-link p-0" wire:click="retryTayon">{{ __('Retry') }}</button>@endif
                            @else <span class="ss-muted">{{ __('saving…') }}</span> @endif</p>
                    @endif
                </div>
            @endif

            @if (in_array($envelope->status, ['sent', 'held'], true))
                <div class="ss-card">
                    <h2 class="ss-card-title"><i class="mdi mdi-cancel text-danger"></i> {{ __('Cancel this request') }}</h2>
                    <form wire:submit="void">
                        <textarea class="form-control form-control-sm mb-2 @error('voidReason') is-invalid @enderror" rows="2" wire:model="voidReason" placeholder="{{ __('Reason (sent to the recipients)') }}" maxlength="500"></textarea>
                        @error('voidReason')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                        <button class="btn btn-sm btn-outline-danger" type="submit" wire:confirm="{{ __('Cancel the request? Signing links stop working immediately.') }}">{{ __('Void') }}</button>
                    </form>
                </div>
            @endif

            @auth
                @unless ($envelope->isPurged())
                    <div class="ss-card">
                        <h2 class="ss-card-title"><i class="mdi mdi-content-save-outline text-primary"></i> {{ __('Save as template') }}</h2>
                        <form wire:submit="saveAsTemplate" class="input-group input-group-sm">
                            <input type="text" class="form-control @error('templateName') is-invalid @enderror" wire:model="templateName" maxlength="190">
                            <div class="input-group-append"><button class="btn btn-outline-primary" type="submit">{{ __('Save') }}</button></div>
                            @error('templateName')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </form>
                    </div>
                @endunless
            @endauth

            @if (! $envelope->isPurged() && ! $envelope->delete_requested_at)
                <details class="ss-card ss-danger">
                    <summary><i class="mdi mdi-delete-outline"></i> {{ __('Delete this document') }}</summary>
                    <p class="small mt-2">{{ $envelope->isCompleted()
                        ? __('Everyone involved will be emailed and can download a copy for :d days. Then the files are deleted. The record (hashes and audit trail) is kept so the document can still be verified.', ['d' => config('simplesign.retention.owner_delete_grace_days')])
                        : __('The files are deleted now. The record (hashes and audit trail) is kept.') }}</p>
                    <form wire:submit="requestDelete">
                        <input type="text" class="form-control form-control-sm mb-2 @error('confirmTitle') is-invalid @enderror" wire:model="confirmTitle" placeholder="{{ __('Type the document name to confirm') }}">
                        @error('confirmTitle')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                        <button class="btn btn-sm btn-danger" type="submit">{{ __('Delete') }}</button>
                    </form>
                </details>
            @endif
        </div>
    </div>
</div>
