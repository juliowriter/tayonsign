<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Tayon\TayonLaunch;
use App\Services\Tayon\TayonLaunchException;
use App\Services\Tayon\TayonLaunchLinker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/** Tayon → Apps → Doc Sign lands here. */
class TayonLaunchController extends Controller
{
    public function __construct(protected TayonLaunchLinker $linker) {}

    /** GET /tayon/connect?code= : exchange once, server to server, before rendering anything. */
    public function connect(Request $request, TayonLaunch $launch): Response
    {
        $code = (string) $request->query('code', '');
        if (! preg_match('/^[A-Za-z0-9_-]{32,128}$/', $code)) {
            return $this->private($this->linker->failed());
        }
        try {
            $data = $launch->exchange($code);
        } catch (TayonLaunchException $e) {
            Log::info('tayon launch', ['outcome' => 'exchange_'.$e->kind]);

            return $this->private($this->linker->failed(match ($e->kind) {
                'not_found' => __('This link has expired. Open the tool again from Tayon.'),
                'rate_limited' => __('Too many attempts. Wait a minute and open the tool again from Tayon.'),
                default => __('We could not reach Tayon right now. Please try again in a few minutes.'),
            }));
        }

        return $this->private($this->linker->handle($data));
    }

    /** GET /tayon/link/confirm/{user}/{nonce} (signed URL, 30 min, checked here so a bad link gets the friendly page): the emailed "it's me" link; same browser session only. */
    public function confirm(Request $request, User $user, string $nonce): Response
    {
        $p = $request->hasValidSignature() ? $this->linker->pending() : null;
        if (! $p || $p['user']->id !== $user->id || ! hash_equals((string) $p['nonce'], $nonce)) {
            Log::info('tayon launch', ['user_id' => $user->id, 'outcome' => 'confirm_link_refused']);

            return $this->private($this->linker->failed(__('This confirmation link has expired or was opened in another browser. Open the tool again from Tayon, in the same browser.')));
        }

        return $this->private($this->linker->complete($user, $p['data'], false, 'linked_by_email'));
    }

    protected function private(Response $r): Response
    {
        $r->headers->set('Cache-Control', 'no-store, private');
        $r->headers->set('Referrer-Policy', 'no-referrer');

        return $r;
    }
}
