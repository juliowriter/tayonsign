<div>
    <div class="ss-page-head"><div><h1 class="ss-title">{{ __('Email log') }}</h1><p class="ss-subtitle">{{ __('Everything sent through Rexset from :from.', ['from' => config('services.rexset.from')]) }}</p></div></div>
    <div class="d-flex flex-wrap mb-2" style="gap:.5rem">
        <input type="search" class="form-control form-control-sm" style="max-width:300px" wire:model.live.debounce.400ms="q" placeholder="{{ __('Recipient email') }}">
        <select class="custom-select custom-select-sm" style="max-width:180px" wire:model.live="status">
            @foreach (['all', 'queued', 'sent', 'failed', 'suppressed'] as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
        </select>
    </div>
    <div class="ss-card p-0"><div class="ss-table-wrap"><table class="ss-table mb-0">
        <thead><tr><th>{{ __('When') }}</th><th>{{ __('Type') }}</th><th>{{ __('To') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($list as $m)
            <tr><td class="text-nowrap ss-hint">{{ $m->created_at->format('M j H:i') }}</td><td>{{ $m->type }}</td><td>{{ $m->to_email }}</td><td>{{ \Illuminate\Support\Str::limit($m->subject, 50) }}</td>
                <td><span class="ss-pill {{ $m->status === 'sent' ? 'ss-pill--ok' : ($m->status === 'failed' ? 'ss-pill--bad' : 'ss-pill--muted') }}">{{ $m->status }}</span> @if ($m->attempts > 1)<span class="ss-hint">×{{ $m->attempts }}</span>@endif
                    @if ($m->error)<div class="ss-hint text-danger" title="{{ $m->error }}">{{ \Illuminate\Support\Str::limit($m->error, 60) }}</div>@endif</td>
                <td>@if ($m->status === 'failed')<button class="btn btn-sm btn-link" wire:click="retry({{ $m->id }})">{{ __('Retry') }}</button>@endif</td></tr>
        @empty <tr><td colspan="6" class="text-center ss-muted py-4">{{ __('No emails.') }}</td></tr> @endforelse
        </tbody></table></div></div>
    <div class="mt-3">{{ $list->links() }}</div>
</div>
