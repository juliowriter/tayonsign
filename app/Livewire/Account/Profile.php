<?php

namespace App\Livewire\Account;

use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Profile extends Component
{
    public string $name = '';

    public string $email = '';

    public string $locale = 'en';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $deletePassword = '';

    /** New email waiting for its code (the account email only changes once the code is confirmed). */
    public ?string $pendingEmail = null;

    public string $emailCode = '';

    protected const PENDING = 'ss_email_change';

    public function mount(): void
    {
        $u = auth()->user();
        $this->name = $u->name;
        $this->email = $u->email;
        $this->locale = $u->locale ?: app()->getLocale();
        $p = session(self::PENDING);
        $this->pendingEmail = $p && $p['user'] === $u->id && $p['expires'] > time() ? $p['email'] : null;
    }

    public function saveProfile(): void
    {
        $u = auth()->user();
        $this->email = mb_strtolower(trim($this->email));
        $data = $this->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($u->id)],
            'locale' => ['required', Rule::in(array_keys(SetLocale::LOCALES))],
        ]);
        $newEmail = $data['email'];
        unset($data['email']);
        $u->update($data);
        session(['locale' => $this->locale]);
        if ($newEmail !== $u->email && ! $this->startEmailChange($newEmail)) {
            return;
        }
        $this->dispatch('toast', type: 'success', text: $this->pendingEmail ? __('Saved. Enter the code we sent to :email to change your email.', ['email' => $this->pendingEmail]) : __('Saved'));
        if (! $this->pendingEmail) {
            $this->redirect(route('account'));
        }
    }

    /** The account email is the sender address of every envelope: a new one must be proven with a code, like guests. */
    protected function startEmailChange(string $email): bool
    {
        $check = \App\Support\EmailCheck::check($email);
        if (! $check['ok']) {
            $this->addError('email', $check['message']);

            return false;
        }
        $key = 'email-change:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('email', __('Too many attempts. Try again in :s seconds.', ['s' => RateLimiter::availableIn($key)]));

            return false;
        }
        RateLimiter::hit($key, 3600);
        $code = (string) random_int(100000, 999999);
        session([self::PENDING => ['user' => auth()->id(), 'email' => $email, 'hash' => Hash::make($code), 'tries' => 0,
            'expires' => now()->addMinutes((int) config('simplesign.links.otp_ttl_minutes'))->timestamp]]);
        app(\App\Services\Notifier::class)->emailChangeCode(auth()->user(), $email, $code);
        $this->pendingEmail = $email;
        $this->email = auth()->user()->email;
        $this->emailCode = '';

        return true;
    }

    public function confirmEmailChange(): void
    {
        $u = auth()->user();
        $p = session(self::PENDING);
        if (! $p || $p['user'] !== $u->id || $p['expires'] < time() || $p['tries'] >= 5) {
            session()->forget(self::PENDING);
            $this->pendingEmail = null;
            $this->addError('emailCode', __('This code has expired. Request a new one.'));

            return;
        }
        $this->validate(['emailCode' => 'required|digits:6']);
        if (! Hash::check($this->emailCode, $p['hash'])) {
            $p['tries']++;
            session([self::PENDING => $p]);
            $this->addError('emailCode', __('That code is not correct.'));

            return;
        }
        session()->forget(self::PENDING);
        if (\App\Models\User::where('email', $p['email'])->whereKeyNot($u->id)->exists()) {
            $this->pendingEmail = null;
            $this->addError('email', __('This email is already used by another account.'));

            return;
        }
        $u->update(['email' => $p['email']]);
        $this->email = $p['email'];
        $this->pendingEmail = null;
        $this->emailCode = '';
        $this->dispatch('toast', type: 'success', text: __('Email changed'));
    }

    public function cancelEmailChange(): void
    {
        session()->forget(self::PENDING);
        $this->pendingEmail = null;
        $this->emailCode = '';
    }

    public function changePassword(): void
    {
        $this->validate([
            'currentPassword' => 'required',
            'newPassword' => ['required', Password::min(8)],
        ]);
        $u = auth()->user();
        if (! Hash::check($this->currentPassword, $u->password)) {
            $this->addError('currentPassword', __('The current password is not correct.'));

            return;
        }
        $u->update(['password' => $this->newPassword]);
        $this->reset('currentPassword', 'newPassword');
        $this->dispatch('toast', type: 'success', text: __('Password changed'));
    }

    public function removeConnection(int $id): void
    {
        auth()->user()->tayonConnections()->whereKey($id)->delete();
        $this->dispatch('toast', type: 'success', text: __('Connection removed'));
    }

    public function deleteAccount()
    {
        $this->validate(['deletePassword' => 'required']);
        $u = auth()->user();
        if (! Hash::check($this->deletePassword, $u->password)) {
            $this->addError('deletePassword', __('The current password is not correct.'));

            return;
        }
        // Signed records outlive the account: envelopes move to "guest" ownership by email, so
        // they can still be opened with a magic link sent to that address and verified forever.
        \App\Models\Envelope::where('user_id', $u->id)->update(['user_id' => null, 'guest_token' => null, 'sender_email' => $u->email, 'sender_verified_at' => now()]);
        foreach ($u->templates as $t) {
            app(\App\Services\Templates::class)->delete($t);
        }
        Auth::logout();
        $u->delete();
        session()->invalidate();
        session()->regenerateToken();

        return $this->redirect(\App\Support\Seo::url('home'));
    }

    public function export(): void
    {
        $u = auth()->user();
        if ($u->hasMany(\App\Models\Export::class)->where('created_at', '>', now()->subHour())->exists()) {
            $this->dispatch('toast', type: 'info', text: __('An export was started less than an hour ago. Check your email.'));

            return;
        }
        $x = \App\Models\Export::create(['user_id' => $u->id]);
        \App\Jobs\ExportJob::dispatch($x->id);
        $this->dispatch('toast', type: 'success', text: __('Export started. We will email you a download link.'));
    }

    public function render()
    {
        return view('livewire.account.profile', [
            'connections' => auth()->user()->tayonConnections()->orderByRaw("case when source = 'tayon_launch' then 0 else 1 end")->orderBy('label')->get(),
            'exports' => \App\Models\Export::where('user_id', auth()->id())->latest()->take(3)->get(),
            'locales' => SetLocale::LOCALES,
        ])->title(__('Account'));
    }
}
