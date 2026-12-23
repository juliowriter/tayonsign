<?php

namespace App\Jobs;

use App\Models\Envelope;
use App\Services\AuditLog;
use App\Services\Finalizer;
use App\Services\Notifier;
use App\Services\Sealer;
use App\Services\Vault;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\App;

/**
 * Stamp → certificate → PAdES seal + timestamp → hash → standalone certificate (sealed) → completed.
 * An envelope is only marked completed after the sealed files are safely in the vault.
 */
class FinalizeEnvelopeJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 8;

    public int $timeout = 600;

    public function __construct(public int $envelopeId)
    {
        $this->onQueue('pdf');
    }

    public function uniqueId(): string
    {
        return 'finalize-'.$this->envelopeId;
    }

    public function backoff(): array
    {
        return [30, 60, 300, 900, 1800, 3600, 7200];
    }

    public function handle(Finalizer $finalizer, Sealer $sealer, Vault $vault, AuditLog $audit, Notifier $notify): void
    {
        $e = Envelope::with(['documents', 'recipients', 'fields', 'signatures'])->find($this->envelopeId);
        if (! $e || $e->status !== Envelope::SENT || ! $e->signers->every(fn ($s) => $s->status === 'signed')) {
            return;
        }
        $prev = App::getLocale();
        App::setLocale($e->locale ?: 'en');
        $tmp = [];
        try {
            $draft = $tmp[] = $vault->tempPath('.pdf');
            $sealed = $tmp[] = $vault->tempPath('.pdf');
            $finalizer->buildDocument($e, $draft);
            $seal = $sealer->seal($draft, $sealed, 'Completed and sealed by TayonSign. Verification ID '.$e->verification_id);
            $finalSha = hash_file('sha256', $sealed);

            $certDraft = $tmp[] = $vault->tempPath('.pdf');
            $certSealed = $tmp[] = $vault->tempPath('.pdf');
            $finalizer->buildCertificate($e->fresh(['documents', 'recipients', 'fields', 'signatures']), $finalSha, $certDraft);
            $sealer->seal($certDraft, $certSealed, 'Certificate of Completion sealed by TayonSign. Verification ID '.$e->verification_id);
            $certSha = hash_file('sha256', $certSealed);

            $finalRel = $e->uuid.'/final/'.$e->verification_id.'-signed.pdf';
            $certRel = $e->uuid.'/final/'.$e->verification_id.'-certificate.pdf';
            $vault->putFile($sealed, $finalRel);
            $vault->putFile($certSealed, $certRel);
            // read back and compare before declaring completion
            if ($vault->sha256($finalRel) !== $finalSha || $vault->sha256($certRel) !== $certSha) {
                throw new \RuntimeException('Vault read-back mismatch.');
            }

            $e->forceFill([
                'status' => Envelope::COMPLETED,
                'completed_at' => now(),
                'final_path' => $finalRel,
                'certificate_path' => $certRel,
                'final_sha256' => $finalSha,
                'certificate_sha256' => $certSha,
                'final_bytes' => filesize($sealed),
                'seal_info' => array_intersect_key($seal, array_flip(['ok', 'signed', 'disabled', 'signer_subject', 'signer_sha256', 'timestamp', 'timestamp_tsa', 'tsa_url', 'signing_time', 'entire_file'])),
            ])->save();
            $audit->record($e, 'completed', ['final_sha256' => $finalSha, 'certificate_sha256' => $certSha], null, 'system');
            if (! empty($seal['signed'])) {
                $audit->record($e, 'sealed', ['final_sha256' => $finalSha, 'timestamp' => $seal['timestamp'] ?? null, 'tsa' => $seal['timestamp_tsa'] ?? null, 'certificate' => $seal['signer_sha256'] ?? null], null, 'system');
            }
            $notify->completed($e->fresh('recipients'));
            if ($e->tayon_connection_id) {
                PushToTayonJob::dispatch($e->id);
            }
        } finally {
            foreach ($tmp as $t) {
                @unlink($t);
            }
            App::setLocale($prev);
        }
    }

    /**
     * All tries used up (e.g. a long TSA outage). The envelope stays "sent" with every signature in place:
     * simplesign:finalize-watchdog queues it again every 10 minutes and Admin → System health shows it
     * under "Envelopes stuck finalizing" and "Queue: failed jobs".
     */
    public function failed(\Throwable $e): void
    {
        \Illuminate\Support\Facades\Log::error('finalize failed after all retries', ['envelope_id' => $this->envelopeId, 'error' => mb_substr($e->getMessage(), 0, 500)]);
    }
}
