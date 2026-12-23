<?php

namespace App\Http\Controllers;

use App\Models\Envelope;
use App\Services\AuditLog;
use App\Services\Notifier;
use App\Services\Sealer;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Public verification of a completed document: issuer, hashes, signers (masked), audit chain, seal. */
class VerifyController extends Controller
{
    public function lookup(Request $request)
    {
        $id = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $request->input('id')));
        if (strlen($id) !== 10) {
            return redirect(Seo::url('verify'))->with('verify_error', __('A verification ID has 10 letters and numbers, for example 7K3M9QX2HT.'));
        }

        return redirect()->route('verify.show', $id);
    }

    public function show(string $verificationId, AuditLog $audit, Notifier $notify)
    {
        $id = strtoupper($verificationId);
        // Crockford: accept common misreadings
        $id = strtr($id, ['O' => '0', 'I' => '1', 'L' => '1']);
        $e = Envelope::where('verification_id', $id)->whereNotIn('status', [Envelope::DRAFT])->with(['recipients', 'documents'])->first();
        if (! $e) {
            return response()->view('verify.show', ['envelope' => null, 'id' => $id], 404);
        }
        $chain = $audit->verify($e);

        return view('verify.show', [
            'envelope' => $e,
            'id' => $id,
            'chain' => $chain,
            'mask' => fn ($m) => $notify->maskEmail($m),
            'hashes' => array_filter([
                'final' => $e->final_sha256,
                'certificate' => $e->certificate_sha256,
                'originals' => $e->documents->map(fn ($d) => ['name' => $d->name, 'sha256' => $d->sha256, 'upload' => $d->upload_sha256])->values()->all(),
            ]),
        ]);
    }

    /** "Email me a fresh download link": only participants get one; the answer is always the same. */
    public function requestCopy(Request $request, string $verificationId, Notifier $notify)
    {
        $email = mb_strtolower(trim((string) $request->input('email')));
        $key = 'verify-copy:'.$request->ip();
        if (! RateLimiter::tooManyAttempts($key, 5) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            RateLimiter::hit($key, 3600);
            $e = Envelope::where('verification_id', strtr(strtoupper($verificationId), ['O' => '0', 'I' => '1', 'L' => '1']))->where('status', Envelope::COMPLETED)->whereNull('purged_at')->first();
            $r = $e?->recipients()->whereRaw('LOWER(email) = ?', [$email])->first();
            if ($r) {
                $notify->copyLink($r);
            } elseif ($e && mb_strtolower((string) $e->ownerEmail()) === $email) {
                $notify->manageLink($email);
            }
        }

        return back()->with('copy_sent', __('If this email belongs to a participant of this document, a new download link is on its way.'));
    }

    public function caCertificate(Sealer $sealer)
    {
        // current CA first, then earlier ones (documents sealed before a certificate change)
        $dir = dirname($sealer->caCertificatePath());
        $files = glob($dir.'/ca-cert*.pem') ?: [];
        usort($files, fn ($a, $b) => (basename($a) === 'ca-cert.pem' ? 0 : 1) <=> (basename($b) === 'ca-cert.pem' ? 0 : 1) ?: strcmp($a, $b));
        $pem = implode("\n", array_map(fn ($f) => trim((string) @file_get_contents($f)), array_filter($files, 'is_readable')));
        abort_if($pem === '', 404);

        return response($pem."\n", 200, ['Content-Type' => 'application/x-pem-file', 'Content-Disposition' => 'attachment; filename="tayonsign-ca.pem"']);
    }
}
