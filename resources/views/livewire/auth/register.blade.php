<div>
    <h4 class="text-center mt-3 mb-1 ss-auth-title">{{ __('Create your free account') }}</h4>
    <p class="text-center text-muted mb-0">{{ __('Keep your document history and save your Tayon connection.') }}</p>

    <form class="form-horizontal auth-form my-4" wire:submit="register">
        <div class="form-group">
            <label for="name">{{ __('Name') }}</label>
            <div class="input-group mb-3">
                <span class="auth-form-icon"><i class="mdi mdi-account"></i></span>
                <input id="name" type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" required autocomplete="name" autofocus>
                @error('name') <span class="invalid-feedback"><strong>{{ $message }}</strong></span> @enderror
            </div>
        </div>
        <div class="form-group">
            <label for="email">{{ __('Email') }}</label>
            <div class="input-group mb-3">
                <span class="auth-form-icon"><i class="mdi mdi-email-outline"></i></span>
                <input id="email" type="email" wire:model="email" class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
                @error('email') <span class="invalid-feedback"><strong>{{ $message }}</strong></span> @enderror
            </div>
        </div>
        <div class="form-group">
            <label for="password">{{ __('Password') }}</label>
            <div class="input-group mb-3">
                <span class="auth-form-icon"><i class="mdi mdi-lock"></i></span>
                <input id="password" type="password" wire:model="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                @error('password') <span class="invalid-feedback"><strong>{{ $message }}</strong></span> @enderror
            </div>
            <small class="text-muted">{{ __('At least 8 characters.') }}</small>
        </div>
        <x-bot-protection action="register" />
        <button class="btn btn-gradient-primary btn-round btn-block mt-3" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="register">{{ __('Create account') }}</span>
            <span wire:loading wire:target="register"><i class="mdi mdi-loading mdi-spin"></i></span>
        </button>
        <p class="ss-hint text-center mt-2 mb-3">{!! __('By creating an account you agree to the :terms and the :privacy.', [
            'terms' => '<a href="'.e(\App\Support\Seo::tayonUrl('terms-of-use')).'" target="_blank" rel="noopener">'.e(__('Terms of Use')).'</a>',
            'privacy' => '<a href="'.e(\App\Support\Seo::tayonUrl('privacy-policy')).'" target="_blank" rel="noopener">'.e(__('Privacy Policy')).'</a>',
        ]) !!}</p>
    </form>
    <p class="text-center text-muted mb-0">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="font-weight-bold">{{ __('Sign in') }}</a></p>
</div>
