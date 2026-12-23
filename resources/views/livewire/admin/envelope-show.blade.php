<div>
    <div class="ss-page-head">
        <div>
            <a href="{{ route('admin.envelopes') }}" class="ss-hint"><i class="mdi mdi-arrow-left"></i> {{ __('Envelopes') }}</a>
            <h1 class="ss-title mt-1">{{ $e->title }} <span class="badge badge-{{ $e->statusClass() }} align-middle">{{ $e->statusLabel() }}</span></h1>
            <p class="ss-subtitle">{{ $e->user ? $e->user->email : $e->sender_email.' ('.__('guest').')' }} · {{ __('created :d', ['d' => $e->created_at->format('M j, Y H:i')]) }} · IP {{ $e->ip }}
                @if ($e->verification_id) · <a href="{{ $e->verifyUrl() }}" target="_blank">{{ $e->verification_id }}</a>@endif</p>
            @if ($e->held_reason)<div class="alert alert-warning py-2 mb-0"><i class="mdi mdi-shield-alert-outline"></i> {{ __('Held:') }} {{ $e->held_reason }}</div>@endif
        </div>
        <div class="d-flex flex-wrap" style="gap:.5rem">
            @if ($e->status === 'held')<button class="btn btn-success" wire:click="release" wire:confirm="{{ __('Release and email the signers?') }}"><i class="mdi mdi-check"></i> {{ __('Release') }}</button>@endif
            @if ($flag?->status !== 'blocked')<button class="btn btn-outline-danger" wire:click="flagSender('blocked')" wire:confirm="{{ __('Block this sender email (and account)?') }}">{{ __('Block sender') }}</button>@endif
            @if ($flag?->status !== 'trusted')<button class="btn btn-light" wire:click="flagSender('trusted')">{{ __('Trust sender') }}</button>@endif
            @if ($flag)<button class="btn btn-link" wire:click="flagSender('none')">{{ __('Clear flag (:s)', ['s' => $flag->status]) }}</button>@endif
        </div>
    </div>

    <div class="row">
        <div class="col-xl-7">
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('Recipients') }}</h5>
                <table class="ss-table"><tbody>
                    @foreach ($e->recipients as $r)
                        <tr><td>{{ $r->name }}<div class="ss-hint">{{ $r->email }}</div></td><td>{{ $r->role }} · {{ $r->auth }}</td><td>{{ $r->statusLabel() }}</td><td class="ss-hint">{{ $r->sign_ip }}</td></tr>
                    @endforeach
                </tbody></table>
            </div>
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('Audit trail') }} <span class="small {{ $chain['ok'] ? 'text-success' : 'text-danger' }}">{{ $chain['ok'] ? __('chain intact') : __('chain broken at :s', ['s' => $chain['broken_at']]) }}</span></h5>
                <ul class="ss-timeline">
                    @foreach ($events as $ev)
                        <li><span class="ss-timeline-time">{{ $ev->getRawOriginal('occurred_at') }}</span> <strong>{{ $text->label($ev->event) }}</strong> <span class="ss-muted">· {{ $ev->actor_label }} · {{ $ev->ip }}</span>
                            @if ($d = $text->detail($ev))<div class="ss-muted small">{{ $d }}</div>@endif</li>
                    @endforeach
                </ul>
            </div>
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('Emails') }}</h5>
                <table class="ss-table"><tbody>
                    @forelse ($emails as $m)
                        <tr><td class="text-nowrap ss-hint">{{ $m->created_at->format('M j H:i') }}</td><td>{{ $m->type }}</td><td>{{ $m->to_email }}</td><td><span class="ss-pill {{ $m->status === 'sent' ? 'ss-pill--ok' : ($m->status === 'failed' ? 'ss-pill--bad' : 'ss-pill--muted') }}">{{ $m->status }}</span></td></tr>
                    @empty <tr><td class="ss-muted">{{ __('None.') }}</td></tr> @endforelse
                </tbody></table>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="ss-card">
                <h5 class="ss-card-title"><i class="mdi mdi-shield-lock-outline"></i> {{ __('Open content (break-glass)') }}</h5>
                <p class="ss-hint">{{ __('Only for abuse investigations or a request from the owner. Your reason is stored in the admin log and in the envelope audit trail, which the owner can see.') }}</p>
                @if ($e->isPurged())
                    <p class="ss-muted">{{ __('Files were purged on :d.', ['d' => $e->purged_at->format('M j, Y')]) }}</p>
                @else
                    <textarea class="form-control form-control-sm mb-2 @error('reason') is-invalid @enderror" rows="2" wire:model="reason" placeholder="{{ __('Reason (min. 10 characters)') }}"></textarea>
                    @error('reason')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                    @foreach ($e->documents as $d)<button class="btn btn-sm btn-outline-secondary mb-1" wire:click="openFile('{{ $d->uuid }}')">{{ \Illuminate\Support\Str::limit($d->name, 40) }}</button>@endforeach
                    @if ($e->isCompleted())
                        <button class="btn btn-sm btn-outline-secondary mb-1" wire:click="openFile('final')">{{ __('Signed PDF') }}</button>
                        <button class="btn btn-sm btn-outline-secondary mb-1" wire:click="openFile('certificate')">{{ __('Certificate') }}</button>
                    @endif
                @endif
            </div>
            @if ($e->message)
                <div class="ss-card"><h5 class="ss-card-title">{{ __('Message to recipients') }}</h5><p class="small" style="white-space:pre-wrap">{{ $e->message }}</p></div>
            @endif
            @if ($reports->isNotEmpty())
                <div class="ss-card"><h5 class="ss-card-title text-danger">{{ __('Abuse reports') }}</h5>
                    @foreach ($reports as $rep)<div class="small mb-2"><strong>{{ $rep->reason }}</strong> · {{ $rep->reporter_email }} · {{ $rep->created_at->diffForHumans() }}<div class="ss-muted">{{ $rep->details }}</div></div>@endforeach
                </div>
            @endif
            @if (in_array($e->status, ['sent', 'held'], true))
                <div class="ss-card"><h5 class="ss-card-title">{{ __('Void') }}</h5>
                    <textarea class="form-control form-control-sm mb-2" rows="2" wire:model="voidReason" placeholder="{{ __('Reason (emailed to recipients)') }}"></textarea>
                    <button class="btn btn-sm btn-danger" wire:click="void" wire:confirm="{{ __('Void this envelope?') }}">{{ __('Void') }}</button></div>
            @endif
        </div>
    </div>
</div>
