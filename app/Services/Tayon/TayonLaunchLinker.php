<?php

namespace App\Services\Tayon;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Support\GuestClaim;
use App\Support\Seo;
use App\Support\Visitor;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns a successful launch exchange into a signed-in, connected TayonSign user (contract steps 4–8):
 * match by tayon_account_uid, else create, else (same email, not linked) ask the owner of that account
 * to confirm once on /tayon/link.
 */
class TayonLaunchLinker
{
    public const PENDING = 'tayon_pending_link';

    public const PENDING_MINUTES = 30;

    public function handle(array $data): Response
    {
        $uid = (string) $data['tayon_account_uid'];
        $email = mb_strtolower(trim((string) $data['email']));

        // 4. a different person signed in in this browser is logged out first
        $current = Auth::user();
        if ($current && ! $this->samePerson($current, $uid, $email)) {
            $this->logout();
            $current = null;
        }

        // 5.1 linked
        if ($user = User::where('tayon_account_uid', $uid)->first()) {
            return $this->complete($user, $data, false, 'linked');
        }
        // already signed in to the account with this email: the session is the proof, link it
        if ($current) {
            return $this->complete($current, $data, false, 'linked_signed_in');
        }
        $existing = User::whereRaw('lower(email) = ?', [$email])->first();
        // 5.2 new user
        if (! $existing) {
            $user = $this->create($data, $email);

            return $user ? $this->complete($user, $data, true, 'created') : $this->failed(__('Something went wrong. Please open the tool again from Tayon.'));
        }
        if ($refusal = $this->refusal($existing)) {
            return $refusal;
        }
        // 5.3 the email belongs to an unlinked account: confirm once
        session()->put(self::PENDING, [
            'user_id' => $existing->id,
            'data' => array_merge($data, ['integration_key' => $data['integration_key'] ? Crypt::encryptString($data['integration_key']) : null]),
            'nonce' => Str::random(40),
            'expires_at' => now()->addMinutes(self::PENDING_MINUTES)->getTimestamp(),
        ]);
        Log::info('tayon launch', ['tayon_account_uid' => $uid, 'outcome' => 'confirm_link']);

        return new RedirectResponse(route('tayon.link'));
    }

    /** The pending link of this browser session, with the key decrypted, or null when missing/expired. */
    public function pending(): ?array
    {
        $p = session(self::PENDING);
        if (! is_array($p) || ($p['expires_at'] ?? 0) < now()->getTimestamp()) {
            return null;
        }
        $user = User::find($p['user_id']);
        if (! $user) {
            return null;
        }
        try {
            $p['data']['integration_key'] = $p['data']['integration_key'] ? Crypt::decryptString($p['data']['integration_key']) : null;
        } catch (\Throwable) {
            return null;
        }
        $p['user'] = $user;

        return $p;
    }

    public function forgetPending(): void
    {
        session()->forget(self::PENDING);
    }

    /** Link (if needed), connect, log in and redirect home. Steps 5 (end) to 8. */
    public function complete(User $user, array $data, bool $created, string $outcome): Response
    {
        if ($refusal = $this->refusal($user)) {
            return $refusal;
        }
        $uid = (string) $data['tayon_account_uid'];
        $this->forgetPending();

        if ($user->tayon_account_uid !== $uid) {
            if (User::where('tayon_account_uid', $uid)->whereKeyNot($user->id)->exists()) {
                // this Tayon login was linked to another account meanwhile (two tabs): never move it silently
                return $this->failed(__('This Tayon login is already linked to another TayonSign account.'));
            }
            $user->forceFill(['tayon_account_uid' => $uid])->save();
        }

        // 6. the automatic connection; a null key leaves every connection alone
        if (! empty($data['integration_key'])) {
            $c = $user->tayonConnections()->firstOrNew(['source' => 'tayon_launch']);
            $c->forceFill([
                'label' => 'Tayon (automatic)',
                'token' => $data['integration_key'],
                'tayon_account_uid' => $uid,
                'account_name' => mb_substr((string) $data['email'], 0, 190),
                'last_used_at' => now(),
            ])->save();
        }

        // 7–8. claim guest work and log in, exactly as after a normal login
        $guest = Visitor::guestToken();
        $verified = Visitor::verifiedEmail();
        Auth::login($user, true);
        session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => request()->ip()])->save();
        $locale = $user->locale && array_key_exists($user->locale, SetLocale::LOCALES) ? $user->locale : null;
        if ($locale) {
            session(['locale' => $locale]);
            app()->setLocale($locale);
        }
        GuestClaim::claim($user, $guest, $verified);
        Log::info('tayon launch', ['tayon_account_uid' => $uid, 'user_id' => $user->id, 'outcome' => $outcome, 'connected' => ! empty($data['integration_key'])]);

        session()->flash('toast', __('Connected to Tayon as :email.', ['email' => $user->email]));

        // not redirect(): inside Livewire (TayonLink) that helper returns Livewire's redirector
        return new RedirectResponse(Seo::url('home', $locale));
    }

    /** The friendly failure page. It never redirects back to Tayon by itself (that would loop). */
    public function failed(?string $message = null, int $status = 200): Response
    {
        return response()->view('tayon.failed', [
            'message' => $message ?? __('This link has expired. Open the tool again from Tayon.'),
            'tayonUrl' => config('services.tayon.app_url'),
        ], $status)->withHeaders(['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer']);
    }

    protected function refusal(User $user): ?Response
    {
        if ($user->isBlocked()) {
            Log::info('tayon launch', ['user_id' => $user->id, 'outcome' => 'refused_blocked']);

            return $this->failed(__('This account has been blocked. Contact support if you think this is a mistake.'));
        }
        if ($user->is_admin) {
            Log::info('tayon launch', ['user_id' => $user->id, 'outcome' => 'refused_admin']);

            return $this->failed(__('Admin accounts cannot be opened from Tayon. Sign in with your password.'));
        }

        return null;
    }

    protected function create(array $data, string $email): ?User
    {
        $name = trim(trim((string) ($data['first_name'] ?? '')).' '.trim((string) ($data['last_name'] ?? '')));
        $locale = array_key_exists((string) ($data['locale'] ?? ''), SetLocale::LOCALES) ? $data['locale'] : app()->getLocale();
        try {
            // no EmailCheck here: Tayon already validated the address
            $user = User::create([
                'name' => mb_substr($name !== '' ? $name : Str::before($email, '@'), 0, 120),
                'email' => $email,
                'password' => Str::password(40),
                'locale' => $locale,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null; // created at the same moment by another request: never link it without confirmation
        }
        $user->forceFill(['created_via' => 'tayon', 'tayon_account_uid' => (string) $data['tayon_account_uid']])->save();

        return $user;
    }

    protected function samePerson(User $u, string $uid, string $email): bool
    {
        return $u->tayon_account_uid ? $u->tayon_account_uid === $uid : mb_strtolower($u->email) === $email;
    }

    protected function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}
