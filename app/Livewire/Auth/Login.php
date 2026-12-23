<?php

namespace App\Livewire\Auth;

use App\Support\GuestClaim;
use App\Support\Visitor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use App\Livewire\Concerns\ProtectsForm;
use Livewire\Component;

#[Layout('layouts.auth')]
class Login extends Component
{
    use ProtectsForm;

    public string $email = '';

    public string $password = '';

    public bool $remember = true;

    public function authenticate()
    {
        $this->validate(['email' => 'required|email', 'password' => 'required']);
        if (! $this->passesBotCheck('login')) {
            return;
        }

        $key = 'login:'.request()->ip().'|'.mb_strtolower($this->email);
        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->addError('email', __('Too many attempts. Try again in :s seconds.', ['s' => RateLimiter::availableIn($key)]));

            return;
        }

        $guest = Visitor::guestToken();
        $verified = Visitor::verifiedEmail();
        if (! Auth::attempt(['email' => mb_strtolower(trim($this->email)), 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($key, 300);
            $this->addError('email', __('These credentials do not match our records.'));

            return;
        }
        RateLimiter::clear($key);

        $user = Auth::user();
        if ($user->isBlocked()) {
            Auth::logout();
            $this->addError('email', __('This account has been blocked. Contact support if you think this is a mistake.'));

            return;
        }

        session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => request()->ip()])->save();
        if ($user->locale) {
            session(['locale' => $user->locale]);
        }
        GuestClaim::claim($user, $guest, $verified);

        return $this->redirectIntended(\App\Support\Seo::url('home'));
    }

    public function render()
    {
        return view('livewire.auth.login')->title(__('Sign in'));
    }
}
