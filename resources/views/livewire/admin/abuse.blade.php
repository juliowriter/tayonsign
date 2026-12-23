<div>
    <div class="ss-page-head"><div><h1 class="ss-title">{{ __('Abuse queue') }}</h1><p class="ss-subtitle">{{ __('Envelopes held by the automatic checks and reports from recipients.') }}</p></div></div>
    <div class="ss-card">
        <h5 class="ss-card-title">{{ __('Held for review') }} <span class="ss-muted">({{ $held->count() }})</span></h5>
        <table class="ss-table"><tbody>
            @forelse ($held as $e)
                <tr><td><a href="{{ route('admin.envelopes.show', $e) }}">{{ $e->title }}</a><div class="ss-hint">{{ $e->user?->email ?? $e->sender_email }}</div></td><td class="small">{{ $e->held_reason }}</td><td class="ss-hint text-nowrap">{{ $e->updated_at->diffForHumans() }}</td></tr>
            @empty <tr><td class="ss-muted py-3">{{ __('Nothing held.') }}</td></tr> @endforelse
        </tbody></table>
    </div>
    <div class="ss-card">
        <h5 class="ss-card-title">{{ __('Open reports') }} <span class="ss-muted">({{ $reports->count() }})</span></h5>
        <table class="ss-table"><tbody>
            @forelse ($reports as $r)
                <tr><td><strong>{{ $r->reason }}</strong><div class="ss-hint">{{ $r->reporter_email }} · {{ $r->created_at->diffForHumans() }}</div>@if ($r->details)<div class="small">{{ $r->details }}</div>@endif</td>
                    <td>@if ($r->envelope)<a href="{{ route('admin.envelopes.show', $r->envelope_id) }}">{{ \Illuminate\Support\Str::limit($r->envelope->title, 40) }}</a><div class="ss-hint">{{ $r->envelope->sender_email }} · {{ $r->envelope->status }}</div>@endif</td>
                    <td class="text-right text-nowrap"><button class="btn btn-sm btn-outline-success" wire:click="resolve({{ $r->id }}, 'no_action')">{{ __('No action') }}</button>
                        <button class="btn btn-sm btn-outline-danger" wire:click="resolve({{ $r->id }}, 'actioned')">{{ __('Actioned') }}</button></td></tr>
            @empty <tr><td class="ss-muted py-3">{{ __('No open reports.') }}</td></tr> @endforelse
        </tbody></table>
    </div>
    @if ($recent->isNotEmpty())
        <div class="ss-card ss-card--tight"><h5 class="ss-card-title">{{ __('Recently resolved') }}</h5>
            @foreach ($recent as $r)<div class="ss-hint py-1">{{ $r->resolved_at?->format('M j') }} · {{ $r->reason }} · {{ $r->resolution }} · {{ $r->envelope?->title }}</div>@endforeach</div>
    @endif
</div>
