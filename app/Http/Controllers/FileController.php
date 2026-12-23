<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Envelope;
use App\Models\Export;
use App\Models\Recipient;
use App\Services\AuditLog;
use App\Services\Vault;
use App\Support\AuditText;
use Illuminate\Support\Str;

/** Every document leaves the vault through here, after an ownership/token check, and is logged. */
class FileController extends Controller
{
    public function __construct(protected Vault $vault, protected AuditLog $audit) {}

    public function ownerDocument(Envelope $envelope, string $document)
    {
        abort_unless($envelope->isOwnedByVisitor(), 404);
        $doc = $this->doc($envelope, $document);

        return $this->vault->response($doc->path, $doc->name);
    }

    public function ownerDownload(Envelope $envelope, string $file)
    {
        abort_unless($envelope->isOwnedByVisitor(), 404);
        if ($file === 'audit') {
            return $this->auditJson($envelope); // the audit trail is kept after the files are purged, so it stays downloadable
        }
        abort_if($envelope->isPurged(), 410);
        abort_unless($envelope->isCompleted(), 404);
        $this->audit->record($envelope, 'downloaded', ['file' => $file]);

        return $this->completed($envelope, $file, true);
    }

    public function signerDocument(string $token, string $document)
    {
        $r = $this->recipient($token);
        $e = $r->envelope;
        abort_unless(in_array($e->status, [Envelope::SENT, Envelope::COMPLETED], true), 404);
        $doc = $this->doc($e, $document);

        return $this->vault->response($doc->path, $doc->name);
    }

    public function signerDownload(string $token, string $file)
    {
        $r = $this->recipient($token);
        $e = $r->envelope;
        if ($file === 'original') {
            abort_unless(in_array($e->status, [Envelope::SENT, Envelope::COMPLETED], true), 404);
            $doc = $this->doc($e, (string) request('d'));
            $this->audit->record($e, 'downloaded', ['file' => 'original: '.$doc->name], $r);

            return $this->vault->response($doc->path, $doc->name, download: true);
        }
        abort_unless($e->isCompleted() && $e->completed_at->gt(now()->subDays((int) config('simplesign.links.download_ttl_days'))), 404);
        $this->audit->record($e, 'downloaded', ['file' => $file], $r);

        return $this->completed($e, $file, true);
    }

    /** Signed, expiring link from the completion email. */
    public function participantDownload(string $recipient, string $file)
    {
        $r = Recipient::where('uuid', $recipient)->firstOrFail();
        $e = $r->envelope;
        abort_unless($e->isCompleted(), 404);
        abort_if($e->isPurged(), 410);
        $this->audit->record($e, 'downloaded', ['file' => $file], $r);

        return $this->completed($e, $file, true);
    }

    public function export(string $export)
    {
        $x = Export::where('uuid', $export)->where('user_id', auth()->id())->where('status', 'ready')->firstOrFail();
        abort_if($x->expires_at?->isPast(), 410);

        return $this->vault->response($x->path, 'simplesign-export-'.$x->created_at->format('Y-m-d').'.zip', 'application/zip', true);
    }

    protected function completed(Envelope $e, string $file, bool $download)
    {
        abort_if($e->isPurged(), 410);
        $base = Str::slug(Str::limit($e->title, 60, '')) ?: 'document';

        return $file === 'certificate'
            ? $this->vault->response($e->certificate_path, $base.'-certificate-'.$e->verification_id.'.pdf', download: $download)
            : $this->vault->response($e->final_path, $base.'-signed-'.$e->verification_id.'.pdf', download: $download);
    }

    public function auditJsonFor(Envelope $e)
    {
        return $this->auditJson($e);
    }

    protected function auditJson(Envelope $e)
    {
        $text = new AuditText;
        $chain = $this->audit->verify($e);
        $data = [
            'envelope' => ['uuid' => $e->uuid, 'title' => $e->title, 'status' => $e->status, 'verification_id' => $e->verification_id,
                'verify_url' => $e->verifyUrl(), 'final_sha256' => $e->final_sha256, 'certificate_sha256' => $e->certificate_sha256,
                'sent_at' => $e->sent_at?->toIso8601String(), 'completed_at' => $e->completed_at?->toIso8601String()],
            'chain' => $chain,
            'hash_algorithm' => 'sha256(prev_hash || canonical_json(event))',
            'events' => $e->events()->get()->map(fn ($ev) => [
                'seq' => $ev->seq, 'event' => $ev->event, 'description' => $text->label($ev->event),
                'occurred_at' => $ev->getRawOriginal('occurred_at').' UTC', 'actor_type' => $ev->actor_type, 'actor' => $ev->actor_label,
                'ip' => $ev->ip, 'user_agent' => $ev->user_agent, 'payload' => $ev->payload, 'prev_hash' => $ev->prev_hash, 'hash' => $ev->hash,
            ])->all(),
        ];

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="audit-'.($e->verification_id ?: $e->uuid).'.json"',
            'Cache-Control' => 'private, no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    protected function recipient(string $token): Recipient
    {
        $r = Recipient::findByToken($token);
        abort_unless($r && $r->isSigner(), 404);

        return $r;
    }

    protected function doc(Envelope $e, string $uuid): Document
    {
        $doc = $e->documents()->where('uuid', $uuid)->first();
        abort_unless($doc && $doc->path, $doc ? 410 : 404);

        return $doc;
    }
}
