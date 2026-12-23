<div>
    <h4 class="text-center mt-3 mb-1 ss-auth-title">{{ __('Forgot your password?') }}</h4>
    @if ($sent)
        <div class="alert alert-success mt-4">{{ __('If an account exists for that email, we sent a link to reset the password. Check your inbox and spam folder.') }}</div>
    @else
        <p class="text-center text-muted mb-0">{{ __('Enter your email and we will send you a reset link.') }}</p>
        <form class="form-horizontal auth-form my-4" wire:submit="send">
            <div class="form-group">
                <label for="email">{{ __('Email') }}</label>
                <div class="input-group mb-3">
                    <span class="auth-form-icon"><i class="mdi mdi-email-outline"></i></span>
                    <input id="email" type="email" wire:model="email" class="form-control @error('email') is-invalid @enderror" required autofocus>
                    @error('email') <span class="invalid-feedback"><strong>{{ $message }}</strong></span> @enderror
                </div>
            </div>
            <x-bot-protection action="forgot" />
            <button class="btn btn-gradient-primary btn-round btn-block mt-2" type="submit" wire:loading.attr="disabled">{{ __('Send reset link') }}</button>
    </form>
    @endif
    <p class="text-center text-muted mt-3 mb-0"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
</div>
