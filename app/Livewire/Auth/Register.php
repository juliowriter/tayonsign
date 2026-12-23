<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Support\GuestClaim;
use App\Support\Visitor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use App\Livewire\Concerns\ProtectsForm;
use Livewire\Component;

#[Layout('layouts.auth')]
class Register extends Component
{
    use ProtectsForm;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public function register()
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
            'password' => ['required', Password::min(8)],
        ]);

        if (! $this->passesBotCheck('register')) {
            return;
        }
        $check = \App\Support\EmailCheck::check($this->email);
        if (! $check['ok']) {
            $this->addError('email', $check['message']);

            return;
        }
        $key = 'register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('Too many attempts. Try again in :s seconds.', ['s' => RateLimiter::availableIn($key)]));

            return;
        }
        RateLimiter::hit($key, 3600);

        $guest = Visitor::guestToken();
        $verified = Visitor::verifiedEmail();
        $user = User::create([
            'name' => trim($this->name),
            'email' => $this->email,
            'password' => $this->password,
            'locale' => app()->getLocale(),
        ]);
        Auth::login($user, true);
        session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => request()->ip()])->save();
        $claimed = GuestClaim::claim($user, $guest, $verified);

        session()->flash('toast', $claimed
            ? __('Welcome! Your :n document(s) are now saved in your account.', ['n' => $claimed])
            : __('Welcome! Your account is ready.'));

        return $this->redirect($claimed ? route('envelopes.index') : \App\Support\Seo::url('home'));
    }

    public function render()
    {
        return view('livewire.auth.register')->title(__('Create free account'));
    }
}
