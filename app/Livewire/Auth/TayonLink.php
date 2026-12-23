<?php

namespace App\Livewire\Auth;

use App\Services\Notifier;
use App\Services\Tayon\TayonLaunchLinker;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * /tayon/link: a TayonSign account already uses the email of the Tayon login that just opened the app.
 * Its owner confirms once, with the password or an emailed link (same browser session), before it is linked.
 */
#[Layout('layouts.auth')]
class TayonLink extends Component
{
    public string $password = '';

    public bool $sent = false;

    public function mount(TayonLaunchLinker $linker)
    {
        if (! $linker->pending()) {
            return $this->redirect(route('login'));
        }
    }

    public function confirmPassword(TayonLaunchLinker $linker)
    {
        $p = $linker->pending();
        if (! $p) {
            return $this->redirect(route('login'));
        }
        $this->validate(['password' => 'required']);
        $user = $p['user'];
        // the login form's throttle: 6 failures per IP + email, then locked for the rest of 5 minutes
        $key = 'login:'.request()->ip().'|'.mb_strtolower($user->email);
        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->addError('password', __('Too many attempts. Try again in :s seconds.', ['s' => RateLimiter::availableIn($key)]));

            return;
        }
        if (! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($key, 300);
            $this->password = '';
            $this->addError('password', __('The password is not correct.'));

            return;
        }
        RateLimiter::clear($key);

        $response = $linker->complete($user, $p['data'], false, 'linked_by_password');
        if (! $response->isRedirect()) {
            $this->addError('password', __('This account has been blocked. Contact support if you think this is a mistake.'));

            return;
        }

        return $this->redirect($response->headers->get('Location'));
    }

    public function emailLink(TayonLaunchLinker $linker, Notifier $notifier)
    {
        $p = $linker->pending();
        if (! $p) {
            return $this->redirect(route('login'));
        }
        $key = 'tayon-link-mail:'.session()->getId();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('password', __('Too many attempts. Try again in :s seconds.', ['s' => RateLimiter::availableIn($key)]));

            return;
        }
        RateLimiter::hit($key, 900);
        $url = URL::temporarySignedRoute('tayon.link.confirm', now()->addMinutes(TayonLaunchLinker::PENDING_MINUTES), ['user' => $p['user']->id, 'nonce' => $p['nonce']]);
        $notifier->tayonLinkConfirm($p['user'], $url);
        Log::info('tayon launch', ['user_id' => $p['user']->id, 'outcome' => 'confirm_link_emailed']);
        $this->sent = true;
    }

    public function cancel(TayonLaunchLinker $linker)
    {
        $linker->forgetPending();

        return $this->redirect(\App\Support\Seo::url('home'));
    }

    public function render(TayonLaunchLinker $linker)
    {
        $p = $linker->pending();

        return view('livewire.auth.tayon-link', ['email' => $p['user']->email ?? ''])->title(__('Link to Tayon'));
    }
}
