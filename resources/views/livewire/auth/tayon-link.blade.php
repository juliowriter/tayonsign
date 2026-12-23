<div>
    <h4 class="text-center mt-3 mb-1 ss-auth-title">{{ __('Link your account to Tayon') }}</h4>
    <p class="text-center text-muted">{{ __("A TayonSign account already exists for :email. Confirm it's you to link it to Tayon.", ['email' => $email]) }}</p>

    @if ($sent)
        <div class="alert alert-success">{{ __('We sent a confirmation link to :email. Open it in this browser within 30 minutes.', ['email' => $email]) }}</div>
    @endif

    <form class="form-horizontal auth-form my-3" wire:submit="confirmPassword">
        <div class="form-group">
            <label for="password">{{ __('Your TayonSign password') }}</label>
            <div class="input-group mb-3">
                <span class="auth-form-icon"><i class="mdi mdi-lock"></i></span>
                <input id="password" type="password" wire:model="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" autofocus>
                @error('password') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
            </div>
        </div>
        <button class="btn btn-gradient-primary btn-round btn-block" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="confirmPassword">{{ __('Confirm and link') }}</span>
            <span wire:loading wire:target="confirmPassword"><i class="mdi mdi-loading mdi-spin"></i></span>
        </button>
    </form>

    <p class="text-center text-muted mb-2">{{ __('Forgot your password, or never set one?') }}</p>
    <button type="button" class="btn btn-outline-primary btn-round btn-block" wire:click="emailLink" wire:loading.attr="disabled">{{ __('Email me a confirmation link') }}</button>
    <button type="button" class="btn btn-link btn-block text-muted mt-2" wire:click="cancel">{{ __('Cancel, keep the accounts separate') }}</button>
</div>
