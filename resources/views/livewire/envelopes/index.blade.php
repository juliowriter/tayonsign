<div>
    <header class="ss-page-head">
        <div>
            <h1 class="ss-title mb-0">{{ __('My documents') }}</h1>
            <p class="ss-subtitle mb-0">{{ __('Everything you sent for signature, with its status and audit trail.') }}</p>
        </div>
        <a href="{{ \App\Support\Seo::url('home') }}" class="btn btn-primary"><i class="mdi mdi-file-plus-outline"></i> {{ __('New document') }}</a>
    </header>

    @guest
        <div class="ss-card ss-guest-box">
            @if ($verifiedEmail)
                <p class="mb-1"><i class="mdi mdi-check-decagram text-success"></i> {{ __('Showing documents sent from :email in this browser.', ['email' => $verifiedEmail]) }}
                    <button type="button" class="btn btn-sm btn-link" wire:click="forgetEmail">{{ __('Forget this email') }}</button></p>
            @elseif ($linkSent)
                <p class="mb-0"><i class="mdi mdi-email-check-outline text-success"></i> {{ __('If documents were sent from that address, a link to see them is in your inbox.') }}</p>
            @else
                <form wire:submit="sendLink">
                    <label class="ss-label mb-1" for="ml">{{ __('Sent documents from another device? Get a link to see them here:') }}</label>
                    <div class="input-group" style="max-width:480px">
                        <input id="ml" type="email" class="form-control @error('email') is-invalid @enderror" wire:model="email" placeholder="{{ __('Your email') }}" required>
                        <div class="input-group-append"><button class="btn btn-outline-primary" type="submit">{{ __('Email me a link') }}</button></div>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <x-bot-protection action="manage_link" />
                </form>
            @endif
            <p class="ss-hint mb-0 mt-2"><a href="{{ route('register') }}">{{ __('Create a free account') }}</a> {{ __('to keep all your documents and templates in one place, on any device.') }}</p>
        </div>
    @endguest

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:.5rem">
        <div class="ss-tabs">
            @php $tabs = ['all' => __('All'), 'drafts' => __('Drafts'), 'sent' => __('Out for signature'), 'completed' => __('Completed'), 'closed' => __('Closed')]; @endphp
            @foreach ($tabs as $k => $label)
                @php $n = match ($k) { 'all' => $counts->sum(), 'drafts' => $counts['draft'] ?? 0, 'sent' => ($counts['sent'] ?? 0) + ($counts['held'] ?? 0), 'completed' => $counts['completed'] ?? 0, 'closed' => collect(\App\Models\Envelope::CLOSED)->sum(fn ($s) => $counts[$s] ?? 0) }; @endphp
                <button type="button" class="{{ $tab === $k ? 'is-active' : '' }}" wire:click="$set('tab', '{{ $k }}')">{{ $label }} <span>{{ $n }}</span></button>
            @endforeach
        </div>
        <input type="search" class="form-control form-control-sm" style="max-width:260px" wire:model.live.debounce.400ms="q" placeholder="{{ __('Search title, signer or ID') }}">
    </div>

    @if ($list->isEmpty())
        <div class="ss-empty">
            <i class="mdi mdi-file-document-outline"></i>
            <p>{{ __('No documents here yet.') }}</p>
            <a href="{{ \App\Support\Seo::url('home') }}" class="btn btn-primary">{{ __('Upload a PDF') }}</a>
        </div>
    @else
        <div class="ss-card p-0">
            <div class="table-responsive">
                <table class="table ss-table mb-0">
                    <thead><tr><th>{{ __('Document') }}</th><th>{{ __('Status') }}</th><th class="d-none d-md-table-cell">{{ __('Recipients') }}</th><th class="d-none d-lg-table-cell">{{ __('Updated') }}</th></tr></thead>
                    <tbody>
                        @foreach ($list as $e)
                            @php $signers = $e->recipients->where('role', 'signer'); @endphp
                            <tr wire:key="env-{{ $e->uuid }}">
                                <td><a href="{{ $e->isDraft() ? route('envelopes.edit', $e) : route('envelopes.show', $e) }}" class="ss-strong">{{ $e->title }}</a>
                                    @if ($e->verification_id && ! $e->isDraft())<div class="ss-muted small">ID {{ $e->verification_id }}</div>@endif</td>
                                <td><span class="badge badge-{{ $e->statusClass() }}">{{ $e->statusLabel() }}</span>
                                    @if ($e->isOpen() && $myEmail && $e->recipients->contains(fn ($r) => $r->role === 'signer' && in_array($r->status, ['sent', 'viewed'], true) && mb_strtolower($r->email) === $myEmail))
                                        <span class="badge badge-warning">{{ __('Waiting for you') }}</span>
                                    @endif
                                    @if ($e->isOpen())<div class="ss-muted small">{{ __(':a of :b signed', ['a' => $signers->where('status', 'signed')->count(), 'b' => $signers->count()]) }}</div>@endif
                                    @if ($e->delete_requested_at)<div class="text-danger small">{{ __('Deletion scheduled') }}</div>@endif</td>
                                <td class="d-none d-md-table-cell"><div class="ss-avatars">@foreach ($e->recipients->take(5) as $r)<span class="ss-avatar" style="--c: {{ $r->colorHex() }}" title="{{ $r->name }} · {{ $r->statusLabel() }}">{{ mb_strtoupper(mb_substr($r->name ?: '?', 0, 1)) }}@if ($r->status === 'signed')<i class="mdi mdi-check"></i>@endif</span>@endforeach</div></td>
                                <td class="d-none d-lg-table-cell ss-muted small">{{ $e->updated_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $list->links() }}</div>
    @endif
</div>
