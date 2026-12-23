<?php

namespace App\Jobs;

use App\Models\Envelope;
use App\Services\AuditLog;
use App\Services\Tayon\TayonException;
use App\Services\Tayon\TayonSign;
use App\Services\Vault;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * After completion: attach the signed PDF and the certificate to each signer's Tayon contact (and to copy
 * recipients that were picked from the CRM)
 * (private files), add a note with the verification link, a tag, and a document_signed event.
 * Every call carries an idempotency key, so retries never duplicate anything.
 */
class PushToTayonJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 6;

    public function __construct(public int $envelopeId) {}

    public function backoff(): array
    {
        return [60, 300, 900, 3600, 7200];
    }

    public function handle(TayonSign $tayon, Vault $vault, AuditLog $audit): void
    {
        $e = Envelope::with(['recipients', 'tayonConnection'])->find($this->envelopeId);
        if (! $e || ! $e->isCompleted() || $e->tayon_push_status === 'done') {
            return;
        }
        if (! $e->tayonConnection) {
            // the owner removed the connection after sending: say so on the envelope page instead of doing nothing silently
            $e->forceFill(['tayon_push_status' => 'failed', 'tayon_push_info' => ['error' => __('The Tayon connection was removed, so nothing was saved to the CRM.'), 'kind' => 'disconnected', 'at' => now()->toIso8601String()]])->save();

            return;
        }
        $token = $e->tayonConnection->token;
        $e->forceFill(['tayon_push_status' => 'pending'])->save();
        $final = $vault->toTemp($e->final_path);
        $cert = $vault->toTemp($e->certificate_path);
        $done = [];
        try {
            foreach ($e->recipients as $r) {
                // copy-only recipients are saved only when they were picked from the CRM; they never become new contacts
                if (! $r->isSigner() && ! $r->tayon_contact_uid) {
                    continue;
                }
                $uid = $r->tayon_contact_uid ?: ($tayon->upsertContact($token, $r->email, $r->name, $r->company)['uid'] ?? null);
                if (! $uid) {
                    continue;
                }
                $key = 'ss-'.$e->verification_id.'-'.$r->uuid;
                $tayon->uploadContactFile($token, $uid, $final, $e->verification_id.' - '.$e->title.' (signed).pdf', $key.'-final');
                $tayon->uploadContactFile($token, $uid, $cert, $e->verification_id.' - Certificate of Completion.pdf', $key.'-cert');
                $tayon->addNote($token, $uid, "Signed through TayonSign: \"{$e->title}\" on ".$e->completed_at->toDayDateTimeString()." UTC.\nVerification: ".$e->verifyUrl(), $key.'-note');
                $tayon->addTags($token, $uid, ['TayonSign: signed']);
                $tayon->event($token, $uid, 'document_signed', [
                    'title' => $e->title, 'verification_id' => $e->verification_id, 'verify_url' => $e->verifyUrl(),
                    'completed_at' => $e->completed_at->toIso8601String(), 'role' => $r->role, 'sha256' => $e->final_sha256,
                ], $key.'-event');
                $done[] = $uid;
            }
            $e->forceFill(['tayon_push_status' => 'done', 'tayon_push_info' => ['contacts' => $done, 'at' => now()->toIso8601String()]])->save();
            $audit->record($e, 'tayon_pushed', ['contacts' => count($done)], null, 'system');
            $e->tayonConnection->forceFill(['last_used_at' => now()])->save();
        } catch (TayonException $ex) {
            $e->forceFill(['tayon_push_status' => 'failed', 'tayon_push_info' => ['error' => $ex->getMessage(), 'kind' => $ex->kind, 'at' => now()->toIso8601String()]])->save();
            if (! in_array($ex->kind, ['auth', 'forbidden'], true)) {
                throw $ex; // retry later
            }
        } finally {
            @unlink($final);
            @unlink($cert);
        }
    }
}
