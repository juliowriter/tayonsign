<div>
    <h4 class="text-center mt-3 mb-1 ss-auth-title">{{ __('Choose a new password') }}</h4>
    <form class="form-horizontal auth-form my-4" wire:submit="save">
        <div class="form-group">
            <label for="email">{{ __('Email') }}</label>
            <div class="input-group mb-3">
                <span class="auth-form-icon"><i class="mdi mdi-email-outline"></i></span>
                <input id="email" type="email" wire:model="email" class="form-control @error('email') is-invalid @enderror" required>
                @error('email') <span class="invalid-feedback"><strong>{{ $message }}</strong></span> @enderror
            </div>
        </div>
        <div class="form-group">
            <label for="password">{{ __('New password') }}</label>
            <div class="input-group mb-3">
                <span class="auth-form-icon"><i class="mdi mdi-lock"></i></span>
                <input id="password" type="password" wire:model="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password" autofocus>
                @error('password') <span class="invalid-feedback"><strong>{{ $message }}</strong></span> @enderror
            </div>
        </div>
        <button class="btn btn-gradient-primary btn-round btn-block" type="submit">{{ __('Save password') }}</button>
    </form>
</div>
