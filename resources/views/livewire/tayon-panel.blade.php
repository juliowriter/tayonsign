<div>
    @if ($open)
        <div class="ss-modal" x-data x-on:keydown.escape.window="$wire.set('open', false)">
            <div class="ss-modal-dialog">
                <header class="ss-modal-head">
                    <strong><i class="mdi mdi-account-box-outline text-primary"></i> {{ $mode === 'files' ? __('Import a PDF from Tayon CRM') : __('Add signers from Tayon CRM') }}</strong>
                    <button type="button" class="ss-modal-close" wire:click="$set('open', false)" aria-label="{{ __('Close') }}"><i class="mdi mdi-close"></i></button>
                </header>
                <div class="ss-modal-body">
                    @guest
                        <p>{{ __('Connecting Tayon CRM needs a free TayonSign account, so your key is stored safely (encrypted) and the signed documents can be saved back to your contacts.') }}</p>
                        <a href="{{ route('register') }}" class="btn btn-primary">{{ __('Create free account') }}</a>
                        <a href="{{ route('login') }}" class="btn btn-link">{{ __('Sign in') }}</a>
                    @else
                        @if ($demo)
                            <div class="alert alert-warning py-2 small"><i class="mdi mdi-flask-outline"></i> {{ __('Demo mode: sample contacts, nothing is read from or written to a real CRM.') }}</div>
                        @endif
                        @if (! $connection)
                            <p class="ss-muted">{{ __('Paste your Tayon Integration Key (Tayon → Settings → API keys). It never leaves our server.') }}</p>
                            <form wire:submit="connect" class="input-group">
                                <input type="password" class="form-control" wire:model="token" placeholder="{{ __('Integration Key') }}" autocomplete="off">
                                <div class="input-group-append"><button class="btn btn-primary" type="submit" wire:loading.attr="disabled">{{ __('Connect') }}</button></div>
                            </form>
                        @else
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="ss-muted small"><i class="mdi mdi-link-variant"></i> {{ $connection->account_name ?: 'Tayon' }} · {{ $connection->maskedToken() }}</span>
                                <button type="button" class="btn btn-sm btn-link text-danger" wire:click="disconnect" wire:confirm="{{ __('Disconnect Tayon?') }}">{{ __('Disconnect') }}</button>
                            </div>
                            @if ($fileContact)
                                <button type="button" class="btn btn-sm btn-link px-0 mb-2" wire:click="$set('fileContact', null)"><i class="mdi mdi-arrow-left"></i> {{ $fileContact['name'] ?? '' }}</button>
                                <ul class="ss-pick">
                                    @foreach ($files as $f)
                                        <li><i class="mdi mdi-file-pdf-box"></i> <span class="flex-grow-1">{{ $f['name'] }} <span class="ss-muted small">{{ number_format(($f['bytes'] ?? 0) / 1024) }} KB</span></span>
                                            <button type="button" class="btn btn-sm btn-primary" wire:click="importFile('{{ $f['uid'] }}')" wire:loading.attr="disabled">{{ __('Import') }}</button></li>
                                    @endforeach
                                </ul>
                            @else
                                <input type="search" class="form-control mb-2" wire:model.live.debounce.400ms="search" placeholder="{{ __('Search by name, email or company') }}" autofocus>
                                <ul class="ss-pick">
                                    @foreach ($contacts as $i => $c)
                                        <li wire:key="tc-{{ $c['uid'] }}">
                                            <span class="ss-avatar">{{ mb_strtoupper(mb_substr($c['name'] ?? '?', 0, 1)) }}</span>
                                            <span class="flex-grow-1"><strong>{{ $c['name'] ?? '' }}</strong><br><span class="ss-muted small">{{ $c['email'] ?? __('no email') }}{{ ! empty($c['company']) ? ' · '.$c['company'] : '' }}</span></span>
                                            <button type="button" class="btn btn-sm btn-outline-primary" wire:click="pick({{ $i }})">{{ $mode === 'files' ? __('Files') : __('Add') }}</button>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($cursor)<button type="button" class="btn btn-sm btn-link" wire:click="runSearch(true)">{{ __('Load more') }}</button>@endif
                            @endif
                        @endif
                        @if ($error)<div class="alert alert-danger py-2 mt-2 mb-0">{{ $error }}</div>@endif
                    @endguest
                </div>
            </div>
        </div>
    @endif
</div>
