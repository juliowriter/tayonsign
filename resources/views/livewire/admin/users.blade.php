<div>
    <div class="ss-page-head">
        <div><h1 class="ss-title">{{ __('Users') }}</h1><p class="ss-subtitle">{{ __('Accounts created on TayonSign.') }}</p></div>
    </div>
    <div class="ss-card">
        <div class="d-flex justify-content-between flex-wrap mb-3" style="gap:.5rem">
            <div class="ss-seg">
                @foreach (['all' => __('All'), 'active' => __('Active'), 'blocked' => __('Blocked'), 'admins' => __('Admins')] as $k => $lbl)
                    <button type="button" class="{{ $status === $k ? 'is-active' : '' }}" wire:click="$set('status', '{{ $k }}')">{{ $lbl }}</button>
                @endforeach
            </div>
            <input type="search" class="form-control form-control-sm" style="width: 240px" placeholder="{{ __('Search name or email…') }}" wire:model.live.debounce.300ms="search">
        </div>
        <div class="ss-table-wrap">
            <table class="ss-table">
                <thead><tr><th>{{ __('User') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Envelopes') }}</th><th class="text-right">{{ __('Templates') }}</th><th>{{ __('Created') }}</th><th>{{ __('Last sign-in') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($users as $u)
                    <tr wire:key="u-{{ $u->id }}">
                        <td><a href="{{ route('admin.users.show', $u) }}" class="font-weight-bold">{{ $u->name }}</a> @if ($u->is_admin)<span class="ss-pill ml-1">admin</span>@endif<div class="ss-hint">{{ $u->email }}</div></td>
                        <td>@if ($u->isBlocked())<span class="ss-pill ss-pill--bad"><i class="mdi mdi-block-helper"></i> {{ __('Blocked') }}</span>@else<span class="ss-pill ss-pill--ok">{{ __('Active') }}</span>@endif</td>
                        <td class="text-right">{{ $u->envelopes_count }}</td>
                        <td class="text-right">{{ $u->templates_count }}</td>
                        <td class="text-nowrap">{{ $u->created_at->translatedFormat('M j, Y') }}</td>
                        <td class="text-nowrap">{{ $u->last_login_at?->diffForHumans() ?? '—' }}</td>
                        <td class="text-right text-nowrap">
                            @if ($u->id !== auth()->id())
                                <button type="button" class="btn btn-sm {{ $u->isBlocked() ? 'btn-outline-primary' : 'btn-outline-danger' }}" wire:click="toggleBlock({{ $u->id }})" wire:confirm="{{ $u->isBlocked() ? __('Unblock this user?') : __('Block this user? They will be signed out.') }}">{{ $u->isBlocked() ? __('Unblock') : __('Block') }}</button>
                            @endif
                            <a href="{{ route('admin.users.show', $u) }}" class="btn btn-sm btn-light"><i class="mdi mdi-chevron-right"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center ss-muted py-4">{{ __('No users found.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $users->links() }}</div>
    </div>
</div>
