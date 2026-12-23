<div>
    <div class="ss-page-head">
        <div><h1 class="ss-title">{{ __('Envelopes') }}</h1><p class="ss-subtitle">{{ __('Metadata only. Opening a document requires a reason and is logged in its audit trail.') }}</p></div>
    </div>
    <div class="d-flex flex-wrap mb-2" style="gap:.5rem">
        <input type="search" class="form-control form-control-sm" style="max-width:320px" wire:model.live.debounce.400ms="q" placeholder="{{ __('Title, email, verification ID or UUID') }}">
        <select class="custom-select custom-select-sm" style="max-width:200px" wire:model.live="status">
            <option value="all">{{ __('All statuses') }}</option>
            @foreach (['draft', 'sent', 'held', 'completed', 'declined', 'voided', 'expired'] as $s)<option value="{{ $s }}">{{ (new \App\Models\Envelope(['status' => $s]))->statusLabel() }}</option>@endforeach
        </select>
    </div>
    <div class="ss-card p-0"><div class="ss-table-wrap">
        <table class="ss-table mb-0">
            <thead><tr><th>{{ __('Created') }}</th><th>{{ __('Envelope') }}</th><th>{{ __('Owner') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Signed') }}</th></tr></thead>
            <tbody>
            @forelse ($list as $e)
                @php $sg = $e->recipients->where('role', 'signer'); @endphp
                <tr>
                    <td class="text-nowrap">{{ $e->created_at->format('M j, Y H:i') }}</td>
                    <td><a href="{{ route('admin.envelopes.show', $e) }}">{{ \Illuminate\Support\Str::limit($e->title, 50) }}</a>@if ($e->verification_id)<div class="ss-hint ss-mono">{{ $e->verification_id }}</div>@endif</td>
                    <td>@if ($e->user)<a href="{{ route('admin.users.show', $e->user) }}">{{ $e->user->email }}</a>@else{{ $e->sender_email ?: '—' }} <span class="ss-pill ss-pill--muted">{{ __('Guest') }}</span>@endif</td>
                    <td><span class="badge badge-{{ $e->statusClass() }}">{{ $e->statusLabel() }}</span>@if ($e->purged_at) <span class="ss-pill ss-pill--muted">{{ __('purged') }}</span>@endif</td>
                    <td class="text-right">{{ $sg->where('status', 'signed')->count() }}/{{ $sg->count() }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center ss-muted py-4">{{ __('Nothing found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
    <div class="mt-3">{{ $list->links() }}</div>
</div>
