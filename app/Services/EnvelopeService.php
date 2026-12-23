<?php

namespace App\Services;

use App\Jobs\FinalizeEnvelopeJob;
use App\Models\Disclosure;
use App\Models\Document;
use App\Models\Envelope;
use App\Models\Field;
use App\Models\Recipient;
use App\Models\Signature;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The envelope state machine: draft → sent (or held) → completed | declined | voided | expired.
 * Every transition writes an audit event.
 */
class EnvelopeService
{
    public function __construct(
        protected Vault $vault,
        protected PdfTools $pdf,
        protected AuditLog $audit,
        protected Notifier $notify,
        protected AbuseGuard $guard,
    ) {}

    // ---- drafts -------------------------------------------------------------------------------

    public function createDraft(string $title): Envelope
    {
        $user = auth()->user();
        $e = new Envelope([
            'title' => mb_substr(trim($title) ?: __('Untitled document'), 0, 190),
            'locale' => app()->getLocale(),
            'status' => Envelope::DRAFT,
            'routing' => 'parallel',
            'sender_name' => $user?->name,
            'sender_email' => $user?->email,
            'sender_verified_at' => $user ? now() : null,
            'ip' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 500),
            'reminder_first_days' => config('simplesign.envelope.reminder_first_days'),
            'reminder_every_days' => config('simplesign.envelope.reminder_every_days'),
            'reminder_max' => config('simplesign.envelope.reminder_max'),
        ]);
        $e->fillOwner();
        if (! $user && ($email = \App\Support\Visitor::verifiedEmail())) {
            $e->sender_email = $email;
            $e->sender_verified_at = now();
        }
        $e->save();
        $this->audit->record($e, 'envelope_created', ['title' => $e->title]);

        return $e;
    }

    /** Validate, normalize, encrypt and attach a PDF. Throws PdfRejected with a user-facing message. */
    public function addDocument(Envelope $e, string $path, string $name, string $source = 'upload'): Document
    {
        $this->assertDraft($e);
        if ($e->documents()->count() >= (int) config('simplesign.uploads.max_documents')) {
            throw new PdfRejected(__('An envelope can hold up to :n documents.', ['n' => config('simplesign.uploads.max_documents')]));
        }
        if (filesize($path) > (int) config('simplesign.uploads.max_mb') * 1048576) {
            throw new PdfRejected(__('The file is larger than :n MB.', ['n' => config('simplesign.uploads.max_mb')]));
        }
        $uploadSha = hash_file('sha256', $path);
        $tmp = $this->vault->tempPath('.pdf');
        try {
            $info = $this->pdf->normalize($path, $tmp);
            $uuid = (string) Str::uuid();
            $rel = $e->uuid.'/docs/'.$uuid.'.pdf';
            $sha = hash_file('sha256', $tmp);
            $this->vault->putFile($tmp, $rel);
            $name = $this->cleanName($name);
            $doc = $e->documents()->create([
                'uuid' => $uuid,
                'position' => (int) $e->documents()->max('position') + 1,
                'name' => $name,
                'source' => $source,
                'upload_sha256' => $uploadSha,
                'sha256' => $sha,
                'path' => $rel,
                'bytes' => filesize($tmp),
                'pages' => $info['pages'],
                'page_sizes' => $info['page_sizes'],
            ]);
        } finally {
            @unlink($tmp);
        }
        if ($e->title === __('Untitled document') || $e->documents()->count() === 1) {
            $e->forceFill(['title' => mb_substr(preg_replace('/\.pdf$/i', '', $name), 0, 190)])->save();
        }
        $e->touchActivity();
        $this->audit->record($e, 'document_added', ['name' => $name, 'pages' => $info['pages'], 'upload_sha256' => $uploadSha, 'sha256' => $sha, 'source' => $source]);

        return $doc;
    }

    public function removeDocument(Envelope $e, Document $doc): void
    {
        $this->assertDraft($e);
        $this->vault->delete($doc->path);
        $doc->fields()->delete();
        $doc->delete();
        $this->audit->record($e, 'document_removed', ['name' => $doc->name, 'sha256' => $doc->sha256]);
    }

    /** Problems that block sending (empty = ready). */
    public function sendProblems(Envelope $e): array
    {
        $e->load(['documents', 'recipients', 'fields']);
        $p = [];
        if ($e->documents->isEmpty()) {
            $p[] = __('Add at least one PDF.');
        }
        $signers = $e->recipients->where('role', 'signer');
        if ($signers->isEmpty()) {
            $p[] = __('Add at least one signer.');
        }
        foreach ($signers as $s) {
            if (! $e->fields->where('recipient_id', $s->id)->whereIn('type', ['signature', 'initials'])->count()) {
                $p[] = __('Place a signature or initials field for :name.', ['name' => $s->name]);
            }
        }
        if (! $e->sender_email || ! $e->sender_verified_at) {
            $p[] = __('Confirm your email address.');
        }
        if (! $e->sender_name) {
            $p[] = __('Enter your name.');
        }

        return $p;
    }

    // ---- sending ------------------------------------------------------------------------------

    public function send(Envelope $e): Envelope
    {
        $this->assertDraft($e);
        if ($problems = $this->sendProblems($e)) {
            throw new RuntimeException(implode(' ', $problems));
        }
        $days = (int) ($e->expires_at ? max(1, now()->diffInDays($e->expires_at, false)) : config('simplesign.envelope.default_expiry_days'));
        $e->forceFill([
            'verification_id' => $this->newVerificationId(),
            'status' => Envelope::SENT,
            'sent_at' => now(),
            'expires_at' => $e->expires_at && $e->expires_at->isFuture() ? $e->expires_at : now()->addDays(min($days, (int) config('simplesign.envelope.max_expiry_days'))),
        ])->save();
        $e->load(['documents', 'recipients', 'fields']);

        $this->audit->record($e, 'envelope_sent', [
            'verification_id' => $e->verification_id,
            'routing' => $e->routing,
            'signers' => $e->recipients->where('role', 'signer')->count(),
            'fields' => $e->fields->count(),
            'expires_at' => $e->expires_at->toIso8601String(),
            'documents' => $e->documents->map(fn ($d) => ['name' => $d->name, 'pages' => $d->pages, 'sha256' => $d->sha256])->values()->all(),
            'recipients' => $e->recipients->map(fn ($r) => ['name' => $r->name, 'email' => $r->email, 'role' => $r->role, 'order' => $r->routing_order, 'auth' => $r->auth])->values()->all(),
        ]);

        if ($reason = $this->guard->reviewReason($e)) {
            $e->forceFill(['status' => Envelope::HELD, 'held_reason' => $reason])->save();
            $this->audit->record($e, 'held_for_review', ['reason' => $reason], null, 'system');
            $this->notify->held($e);

            return $e;
        }
        $this->startRouting($e);

        return $e;
    }

    /** Admin released a held envelope. */
    public function release(Envelope $e): void
    {
        if ($e->status !== Envelope::HELD) {
            return;
        }
        $e->forceFill(['status' => Envelope::SENT, 'held_reason' => null])->save();
        $this->audit->record($e, 'released', [], null, 'admin', auth()->id() ? 'administrator #'.auth()->id() : 'administrator');
        $this->notify->released($e);
        $this->startRouting($e->fresh(['recipients']));
    }

    protected function startRouting(Envelope $e): void
    {
        foreach ($e->recipients->where('role', 'cc') as $cc) {
            $cc->forceFill(['status' => 'cc', 'sent_at' => now()])->save();
            $this->notify->ccNotice($cc);
        }
        $this->inviteNext($e);
    }

    /** Invite the signers whose turn it is (sequential) or everyone (parallel). */
    public function inviteNext(Envelope $e): void
    {
        $e->load('recipients');
        $signers = $e->recipients->where('role', 'signer');
        $due = $e->routing === 'parallel'
            ? $signers->where('status', 'pending')
            : $signers->where('status', 'pending')->where('routing_order', $e->currentRoutingOrder());
        // sequential: never jump ahead while someone of an earlier order has not signed
        if ($e->routing !== 'parallel' && $signers->where('routing_order', '<', $e->currentRoutingOrder())->where('status', '!=', 'signed')->count()) {
            return;
        }
        foreach ($due as $r) {
            $token = $r->issueToken();
            $r->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
            $this->notify->invite($r, $token);
        }
    }

    public function remind(Envelope $e, Recipient $r, bool $automatic = false): bool
    {
        if (! $e->isOpen() || ! in_array($r->status, ['sent', 'viewed'], true)) {
            return false;
        }
        $token = $r->issueToken(); // old link stops working: only the newest email is valid
        $r->forceFill(['last_reminded_at' => now(), 'reminders_sent' => $r->reminders_sent + ($automatic ? 1 : 0)])->save();
        $this->notify->invite($r, $token, reminder: true);

        return true;
    }

    // ---- signing ------------------------------------------------------------------------------

    public function recordView(Recipient $r): void
    {
        if (! $r->viewed_at) {
            $r->forceFill(['viewed_at' => now(), 'status' => $r->status === 'sent' ? 'viewed' : $r->status])->save();
        }
        $e = $r->envelope;
        $this->audit->record($e, 'document_viewed', ['documents' => $e->documents->map(fn ($d) => ['name' => $d->name, 'sha256' => $d->sha256])->values()->all()], $r);
    }

    public function consent(Recipient $r, Disclosure $d): void
    {
        $r->forceFill(['consented_at' => now(), 'disclosure_id' => $d->id])->save();
        $this->audit->record($r->envelope, 'consent_given', [
            'disclosure_id' => $d->id, 'disclosure_version' => $d->version, 'locale' => $d->locale, 'disclosure_sha256' => $d->sha256,
            'statement' => __('I agree to use electronic records and signatures for this document, and I have read the Electronic Records and Signature Disclosure.'),
        ], $r);
    }

    /** Store an adopted signature or initials (PNG from the browser, re-encoded server-side). */
    public function adopt(Recipient $r, string $kind, string $method, string $pngData, ?string $typed = null, ?string $font = null): Signature
    {
        if (! in_array($kind, ['signature', 'initials'], true) || ! in_array($method, ['typed', 'drawn', 'uploaded'], true)) {
            throw new RuntimeException('Invalid signature.');
        }
        $png = $this->cleanPng($pngData);
        $e = $r->envelope;
        $rel = $e->uuid.'/sig/'.$r->uuid.'-'.$kind.'-'.Str::random(6).'.png';
        $this->vault->putContents($png, $rel);
        $sig = Signature::create([
            'envelope_id' => $e->id, 'recipient_id' => $r->id, 'kind' => $kind, 'method' => $method,
            'typed_text' => $typed ? mb_substr($typed, 0, 120) : null, 'font' => $font ? mb_substr($font, 0, 40) : null,
            'path' => $rel, 'sha256' => hash('sha256', $png), 'adopted_at' => now(),
        ]);
        $this->audit->record($e, $kind === 'signature' ? 'signature_adopted' : 'initials_adopted', ['method' => $method, 'sha256' => $sig->sha256, 'font' => $font], $r);

        return $sig;
    }

    /**
     * Apply the signer's values and mark them signed. $values: [field uuid => value].
     * Returns problems (empty on success).
     */
    public function finishSigning(Recipient $r, array $values): array
    {
        $e = $r->envelope()->with(['fields', 'signatures', 'documents'])->first();
        if (! $e->isOpen() || ! in_array($r->status, ['sent', 'viewed'], true) || ! $r->consented_at) {
            return [__('This document can no longer be signed.')];
        }
        $mine = $e->fields->where('recipient_id', $r->id);
        $problems = [];
        $hasSig = fn (string $kind) => $e->signatures->where('recipient_id', $r->id)->where('kind', $kind)->isNotEmpty();
        $updates = [];
        foreach ($mine as $f) {
            $v = $values[$f->uuid] ?? null;
            $v = is_string($v) ? trim(mb_substr($v, 0, 1000)) : (is_bool($v) ? ($v ? '1' : '') : (string) ($v ?? ''));
            switch ($f->type) {
                case 'signature':
                case 'initials':
                    $v = $v !== '' && $hasSig($f->type) ? 'adopted' : '';
                    break;
                case 'date':
                    $v = now()->timezone('UTC')->format($f->options['format'] ?? $this->dateFormat($e->locale));
                    break;
                case 'name':
                    $v = $r->name;
                    break;
                case 'email':
                    $v = $r->email;
                    break;
                case 'company':
                    $v = $v !== '' ? $v : (string) $r->company;
                    break;
                case 'checkbox':
                    $v = in_array($v, ['1', 'true', 'on', 'yes'], true) ? '1' : '';
                    break;
                case 'dropdown':
                case 'radio':
                    $opts = array_map('strval', $f->options['choices'] ?? []);
                    $v = in_array($v, $opts, true) ? $v : '';
                    break;
            }
            if ($f->required && $v === '') {
                $problems[] = __('Complete the required field: :f.', ['f' => $f->label ?: Field::typeLabel($f->type)]);
            }
            $updates[$f->id] = $v;
        }
        if ($problems) {
            return array_values(array_unique($problems));
        }

        DB::transaction(function () use ($r, $e, $updates) {
            foreach ($updates as $id => $v) {
                Field::whereKey($id)->update(['value' => $v === '' ? null : $v, 'filled_at' => now()]);
            }
            $r->forceFill([
                'status' => 'signed', 'signed_at' => now(), 'token_hash' => $r->token_hash,
                'sign_ip' => request()->ip(), 'sign_user_agent' => mb_substr((string) request()->userAgent(), 0, 500),
            ])->save();
            $this->audit->record($e, 'signed', [
                'fields' => count($updates),
                'values_sha256' => hash('sha256', json_encode($updates)),
                'intent' => __('By selecting Finish, I am signing this document electronically.'),
                'documents' => $e->documents->map(fn ($d) => ['name' => $d->name, 'sha256' => $d->sha256])->values()->all(),
            ], $r);
        });

        $e->refresh()->load('recipients');
        $this->notify->signerCompleted($e, $r);
        if ($e->signers->every(fn ($s) => $s->status === 'signed')) {
            FinalizeEnvelopeJob::dispatch($e->id);
        } else {
            $this->inviteNext($e);
        }

        return [];
    }

    public function decline(Recipient $r, string $reason): void
    {
        $e = $r->envelope;
        if (! $e->isOpen()) {
            return;
        }
        $reason = mb_substr(trim($reason), 0, 1000);
        $r->forceFill(['status' => 'declined', 'declined_at' => now(), 'decline_reason' => $reason])->save();
        $e->forceFill(['status' => Envelope::DECLINED, 'closed_at' => now()])->save();
        $this->audit->record($e, 'declined', ['reason' => $reason], $r);
        $this->notify->declined($e->fresh('recipients'), $r);
    }

    public function void(Envelope $e, string $reason): void
    {
        if (! in_array($e->status, [Envelope::SENT, Envelope::HELD], true)) {
            return;
        }
        $e->forceFill(['status' => Envelope::VOIDED, 'voided_at' => now(), 'closed_at' => now(), 'void_reason' => mb_substr(trim($reason), 0, 500)])->save();
        $e->recipients()->update(['token_hash' => null]);
        $this->audit->record($e, 'voided', ['reason' => $e->void_reason], null, auth()->user()?->is_admin && ! $e->isOwnedByVisitor() ? 'admin' : 'sender');
        $this->notify->voided($e->fresh('recipients'));
    }

    public function expire(Envelope $e): void
    {
        if (! $e->isOpen()) {
            return;
        }
        $e->forceFill(['status' => Envelope::EXPIRED, 'closed_at' => now()])->save();
        $e->recipients()->update(['token_hash' => null]);
        $this->audit->record($e, 'expired', [], null, 'system');
        $this->notify->expired($e);
    }

    // ---- helpers ------------------------------------------------------------------------------

    public function newVerificationId(): string
    {
        $alphabet = '0123456789ABCDEFGHJKMNPQRSTVWXYZ'; // Crockford base32: no I, L, O, U
        do {
            $id = '';
            for ($i = 0; $i < 10; $i++) {
                $id .= $alphabet[random_int(0, 31)];
            }
        } while (Envelope::where('verification_id', $id)->exists());

        return $id;
    }

    public function dateFormat(string $locale): string
    {
        return $locale === 'en' ? 'm/d/Y' : 'd/m/Y';
    }

    protected function assertDraft(Envelope $e): void
    {
        if (! $e->isDraft()) {
            throw new RuntimeException(__('This document was already sent and cannot be changed.'));
        }
    }

    protected function cleanName(string $name): string
    {
        $name = trim(preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', ' ', $name));
        $name = mb_substr($name ?: 'document.pdf', 0, 180);

        return preg_match('/\.pdf$/i', $name) ? $name : $name.'.pdf';
    }

    /** Decode a data: URL / base64 PNG, check its size and re-encode it (drops metadata and tricks). */
    protected function cleanPng(string $data): string
    {
        $raw = base64_decode(preg_replace('#^data:image/png;base64,#', '', $data), true);
        if ($raw === false || strlen($raw) > 800_000 || ! str_starts_with($raw, "\x89PNG")) {
            throw new RuntimeException(__('The signature image is not valid.'));
        }
        $info = @getimagesizefromstring($raw);
        if (! $info || $info[0] > 2000 || $info[1] > 1000 || $info[0] < 20 || $info[1] < 10) {
            throw new RuntimeException(__('The signature image is not valid.'));
        }
        $img = @imagecreatefromstring($raw);
        if (! $img) {
            throw new RuntimeException(__('The signature image is not valid.'));
        }
        imagesavealpha($img, true);
        ob_start();
        imagepng($img, null, 6);
        imagedestroy($img);

        return (string) ob_get_clean();
    }
}
