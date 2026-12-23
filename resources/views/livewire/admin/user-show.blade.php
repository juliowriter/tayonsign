<div>
    <div class="ss-page-head">
        <div>
            <a href="{{ route('admin.users') }}" class="ss-hint"><i class="mdi mdi-arrow-left"></i> {{ __('Users') }}</a>
            <h1 class="ss-title mt-1">{{ $u->name }}
                @if ($u->isBlocked())<span class="ss-pill ss-pill--bad align-middle">{{ __('Blocked') }}</span>@else<span class="ss-pill ss-pill--ok align-middle">{{ __('Active') }}</span>@endif
                @if ($u->is_admin)<span class="ss-pill align-middle">admin</span>@endif
            </h1>
            <p class="ss-subtitle">{{ $u->email }} · {{ __('Member since :date', ['date' => $u->created_at->translatedFormat('M j, Y')]) }} · {{ __('Last sign-in') }}: {{ $u->last_login_at?->diffForHumans() ?? '—' }} @if ($u->last_login_ip)({{ $u->last_login_ip }})@endif</p>
        </div>
        @if ($u->id !== auth()->id())
            <div class="d-flex flex-wrap" style="gap:.5rem">
                <button type="button" class="btn {{ $u->isBlocked() ? 'btn-outline-primary' : 'btn-outline-danger' }}" wire:click="toggleBlock" wire:confirm="{{ $u->isBlocked() ? __('Unblock this user?') : __('Block this user? They will be signed out.') }}">
                    <i class="mdi {{ $u->isBlocked() ? 'mdi-lock-open-outline' : 'mdi-block-helper' }}"></i> {{ $u->isBlocked() ? __('Unblock') : __('Block') }}</button>
                <button type="button" class="btn btn-light" wire:click="toggleAdmin" wire:confirm="{{ __('Change admin access for this user?') }}">{{ $u->is_admin ? __('Remove admin') : __('Make admin') }}</button>
                <button type="button" class="btn btn-danger" wire:click="deleteUser" wire:confirm="{{ __('Delete this user? Their sent documents are kept (owned by their email) so signers keep their records.') }}"><i class="mdi mdi-delete-outline"></i> {{ __('Delete') }}</button>
            </div>
        @endif
    </div>

    <div class="ss-stats">
        <div class="ss-stat"><div class="ss-stat-label">{{ __('Sent') }}</div><div class="ss-stat-value">{{ number_format($stats['sent']) }}</div></div>
        <div class="ss-stat"><div class="ss-stat-label">{{ __('Completed') }}</div><div class="ss-stat-value">{{ number_format($stats['completed']) }}</div></div>
        <div class="ss-stat"><div class="ss-stat-label">{{ __('Templates') }}</div><div class="ss-stat-value">{{ number_format($stats['templates']) }}</div></div>
    </div>

    <div class="row">
        <div class="col-xl-7">
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('Envelopes') }}</h5>
                <div class="ss-table-wrap">
                    <table class="ss-table">
                        <thead><tr><th>{{ __('Created') }}</th><th>{{ __('Envelope') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Signed') }}</th></tr></thead>
                        <tbody>
                        @forelse ($envelopes as $e)
                            @php $sg = $e->recipients->where('role', 'signer'); @endphp
                            <tr><td class="text-nowrap">{{ $e->created_at->translatedFormat('M j, Y H:i') }}</td><td><a href="{{ route('admin.envelopes.show', $e) }}">{{ \Illuminate\Support\Str::limit($e->title, 50) }}</a></td><td><span class="badge badge-{{ $e->statusClass() }}">{{ $e->statusLabel() }}</span></td><td class="text-right">{{ $sg->where('status', 'signed')->count() }}/{{ $sg->count() }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center ss-muted py-4">{{ __('No envelopes yet.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('Templates') }}</h5>
                <table class="ss-table">
                    <tbody>
                    @forelse ($templates as $t)
                        <tr><td>{{ $t->name }}<div class="ss-hint">{{ $t->created_at->translatedFormat('M j, Y') }}</div></td><td class="text-right">{{ trans_choice('used :n time|used :n times', $t->uses, ['n' => $t->uses]) }}</td></tr>
                    @empty
                        <tr><td class="text-center ss-muted py-4">{{ __('No templates.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($actions->isNotEmpty())
                <div class="ss-card ss-card--tight">
                    <h5 class="ss-card-title">{{ __('Admin log') }}</h5>
                    @foreach ($actions as $a)
                        <div class="ss-hint py-1">{{ $a->created_at->translatedFormat('M j, Y H:i') }} · <strong>{{ $a->action }}</strong> {{ __('by') }} {{ $a->admin?->name ?? '—' }}</div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
