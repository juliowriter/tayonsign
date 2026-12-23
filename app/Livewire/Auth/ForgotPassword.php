<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\Notifier;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use App\Livewire\Concerns\ProtectsForm;
use Livewire\Component;

#[Layout('layouts.auth')]
class ForgotPassword extends Component
{
    use ProtectsForm;

    public string $email = '';

    public bool $sent = false;

    public function send(Notifier $notifier)
    {
        if (! $this->passesBotCheck('forgot')) {
            return;
        }
        $this->validate(['email' => 'required|email']);
        $key = 'forgot:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('Too many attempts. Try again in :s seconds.', ['s' => RateLimiter::availableIn($key)]));

            return;
        }
        RateLimiter::hit($key, 3600);

        $user = User::where('email', mb_strtolower(trim($this->email)))->first();
        if ($user && ! $user->isBlocked()) {
            $token = Password::broker()->createToken($user);
            $url = route('password.reset', ['token' => $token, 'email' => $user->email]);
            $notifier->passwordReset($user, $url); // queued, logged in email_log, retried like every other email
        }
        // same answer whether or not the account exists
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.auth.forgot-password')->title(__('Forgot password'));
    }
}
