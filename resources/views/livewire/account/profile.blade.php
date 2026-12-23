<div>
    <div class="ss-page-head">
        <div>
            <h1 class="ss-title">{{ __('Account') }}</h1>
            <p class="ss-subtitle">{{ __('Member since :date', ['date' => auth()->user()->created_at->translatedFormat('M j, Y')]) }}</p>
        </div>
    </div>
    <div class="row">
        <div class="col-xl-6">
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('Profile') }}</h5>
                <form wire:submit="saveProfile">
                    <div class="form-group">
                        <label for="pn">{{ __('Name') }}</label>
                        <input id="pn" type="text" class="form-control @error('name') is-invalid @enderror" wire:model="name">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="form-group">
                        <label for="pe">{{ __('Email') }}</label>
                        <input id="pe" type="email" class="form-control @error('email') is-invalid @enderror" wire:model="email">
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <small class="ss-hint">{{ __('Changing it sends a code to the new address; it changes once you enter the code.') }}</small>
                    </div>
                    <div class="form-group">
                        <label for="pl">{{ __('Language') }}</label>
                        <select id="pl" class="custom-select" wire:model="locale">
                            @foreach ($locales as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <button class="btn btn-primary" type="submit">{{ __('Save') }}</button>
                </form>
                @if ($pendingEmail)
                    <form wire:submit="confirmEmailChange" class="mt-3 pt-3" style="border-top:1px solid var(--ss-border)">
                        <label for="ec">{{ __('Enter the 6-digit code we sent to :email', ['email' => $pendingEmail]) }}</label>
                        <div class="d-flex" style="gap:.5rem">
                            <input id="ec" type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code" class="form-control @error('emailCode') is-invalid @enderror" style="max-width:10rem" wire:model="emailCode">
                            <button class="btn btn-primary" type="submit">{{ __('Confirm') }}</button>
                            <button class="btn btn-outline-secondary" type="button" wire:click="cancelEmailChange">{{ __('Cancel') }}</button>
                        </div>
                        @error('emailCode') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </form>
                @endif
            </div>
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('Change password') }}</h5>
                @if (auth()->user()->createdByTayon())
                    <p class="ss-hint">{{ __("Your account was created from Tayon, so it has a random password. To set your own, sign out and use 'Forgot password?' on the sign-in page.") }}</p>
                @endif
                <form wire:submit="changePassword">
                    <div class="form-group">
                        <label for="cp">{{ __('Current password') }}</label>
                        <input id="cp" type="password" class="form-control @error('currentPassword') is-invalid @enderror" wire:model="currentPassword" autocomplete="current-password">
                        @error('currentPassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="form-group">
                        <label for="np">{{ __('New password') }}</label>
                        <input id="np" type="password" class="form-control @error('newPassword') is-invalid @enderror" wire:model="newPassword" autocomplete="new-password">
                        @error('newPassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button class="btn btn-primary" type="submit">{{ __('Change password') }}</button>
                </form>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('Tayon connections') }}</h5>
                <p class="ss-muted" style="font-size:.86rem">{{ __('Your Tayon Integration Key, used to pick signers and documents from the CRM and save signed documents back. Stored encrypted.') }}</p>
                @forelse ($connections as $c)
                    <div class="d-flex justify-content-between align-items-center py-2" style="border-top:1px solid var(--ss-border)">
                        <div><strong>{{ $c->account_name ?: $c->label }}</strong> <span class="ss-hint">{{ $c->maskedToken() }}</span>
                            @if ($c->source === 'tayon_launch') <span class="badge badge-soft-primary">{{ __('Automatic (from Tayon)') }}</span> @endif
                            <div class="ss-hint">{{ $c->last_used_at ? __('Last used :d', ['d' => $c->last_used_at->diffForHumans()]) : '' }}</div></div>
                        <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeConnection({{ $c->id }})" wire:confirm="{{ __('Remove this connection?') }}">{{ __('Remove') }}</button>
                    </div>
                @empty
                    <p class="ss-hint mb-0">{{ __('No saved connections.') }} {{ __('Connect it from the recipients step of any document.') }}</p>
                @endforelse
            </div>
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('Export your data') }}</h5>
                <p class="ss-muted" style="font-size:.86rem">{{ __('Download every document, Certificate of Completion and audit trail in one ZIP. Your documents are yours.') }}</p>
                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="export"><i class="mdi mdi-folder-download-outline"></i> {{ __('Export everything') }}</button>
                @foreach ($exports as $x)
                    <div class="ss-hint mt-2">{{ $x->created_at->diffForHumans() }} ·
                        @if ($x->status === 'ready') <a href="{{ route('account.export.download', $x->uuid) }}">{{ __('Download') }}</a> ({{ number_format($x->bytes / 1048576, 1) }} MB)
                        @else {{ ['pending' => __('preparing…'), 'failed' => __('failed'), 'expired' => __('expired')][$x->status] ?? $x->status }} @endif</div>
                @endforeach
            </div>
            <div class="ss-card" x-data="{ open: false }">
                <h5 class="ss-card-title text-danger">{{ __('Delete account') }}</h5>
                <p class="ss-muted" style="font-size:.86rem">{{ __('Deletes your account, templates and saved connections. Documents you sent stay available to everyone who signed them, and you can still open them with a link sent to your email.') }}</p>
                @if (auth()->user()->createdByTayon())
                    <p class="ss-hint">{{ __("Your account was created from Tayon, so it has a random password. To set your own, sign out and use 'Forgot password?' on the sign-in page.") }}</p>
                @endif
                <button type="button" class="btn btn-sm btn-outline-danger" x-show="!open" x-on:click="open = true">{{ __('Delete my account') }}</button>
                <form x-show="open" x-cloak wire:submit="deleteAccount" class="mt-2">
                    <div class="form-group">
                        <label for="dp">{{ __('Confirm with your password') }}</label>
                        <input id="dp" type="password" class="form-control @error('deletePassword') is-invalid @enderror" wire:model="deletePassword">
                        @error('deletePassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button class="btn btn-danger btn-sm" type="submit">{{ __('Delete permanently') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
