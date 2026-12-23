<div>
    <h4 class="text-center mt-3 mb-1 ss-auth-title">{{ __('Welcome back') }}</h4>
    <p class="text-center text-muted mb-0">{{ __('Sign in to keep your documents in one place.') }}</p>

    @if (session('success'))
        <div class="alert alert-success mt-3">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger mt-3">{{ session('error') }}</div>
    @endif

    <form class="form-horizontal auth-form my-4" wire:submit="authenticate">
        <div class="form-group">
            <label for="email">{{ __('Email') }}</label>
            <div class="input-group mb-3">
                <span class="auth-form-icon"><i class="mdi mdi-email-outline"></i></span>
                <input id="email" type="email" wire:model="email" class="form-control @error('email') is-invalid @enderror" required autocomplete="email" autofocus>
                @error('email') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
            </div>
        </div>
        <div class="form-group">
            <label for="password">{{ __('Password') }}</label>
            <div class="input-group mb-3">
                <span class="auth-form-icon"><i class="mdi mdi-lock"></i></span>
                <input id="password" type="password" wire:model="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                @error('password') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
            </div>
        </div>
        <div class="form-group row mt-3">
            <div class="col-sm-6">
                <div class="custom-control custom-switch switch-success">
                    <input class="custom-control-input" type="checkbox" id="remember" wire:model="remember">
                    <label class="custom-control-label text-muted" for="remember">{{ __('Remember me') }}</label>
                </div>
            </div>
            <div class="col-sm-6 text-right">
                <a href="{{ route('password.request') }}" class="text-muted font-13">{{ __('Forgot password?') }}</a>
            </div>
        </div>
        <x-bot-protection action="login" />
        <button class="btn btn-gradient-primary btn-round btn-block" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="authenticate">{{ __('Sign in') }}</span>
            <span wire:loading wire:target="authenticate"><i class="mdi mdi-loading mdi-spin"></i></span>
        </button>
    </form>
    <p class="text-center text-muted">{{ __("Don't have an account?") }} <a href="{{ route('register') }}" class="font-weight-bold">{{ __('Create one, it is free') }}</a></p>
    <p class="text-center text-muted font-12 mb-0">{{ __('An account is optional. You can run documents without one.') }}</p>
</div>
