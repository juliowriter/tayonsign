<?php

namespace App\Services;

use App\Jobs\SendMailJob;
use App\Models\EmailLog;
use App\Models\Envelope;
use App\Models\Export;
use App\Models\Recipient;
use App\Models\Suppression;
use App\Models\User;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;

/** Every email TayonSign sends. All go through the queue (SendMailJob → Rexset) and email_log. */
class Notifier
{
    public function __construct(protected AuditLog $audit) {}

    // ---- guest sender -------------------------------------------------------------------------

    public function senderCode(string $email, string $code): void
    {
        $this->queue('sender_code', $email, null, __('Your TayonSign verification code: :code', ['code' => $code]), [
            'heading' => __('Confirm your email'),
            'lines' => [__('Use this code to confirm your email address and send your document:')],
            'code' => $code,
            'note' => __('The code expires in :m minutes. If you did not request it, ignore this email.', ['m' => config('simplesign.links.otp_ttl_minutes')]),
        ]);
    }

    public function manageLink(string $email): void
    {
        $url = URL::temporarySignedRoute('sender.magic', now()->addDays((int) config('simplesign.links.manage_ttl_days')), ['email' => $email]);
        $this->queue('manage_link', $email, null, __('Manage your TayonSign documents'), [
            'heading' => __('Your documents, on any device'),
            'lines' => [__('Open this link to see and manage the documents you sent from :email without an account.', ['email' => $email])],
            'button' => [__('Open my documents'), $url],
            'note' => __('The link works for :d days. Create a free account to keep everything in one place.', ['d' => config('simplesign.links.manage_ttl_days')]),
        ]);
    }

    // ---- accounts -----------------------------------------------------------------------------

    public function passwordReset(User $user, string $url): void
    {
        $prev = App::getLocale();
        App::setLocale($user->locale ?: $prev);
        try {
            $this->queue('password_reset', $user->email, $user->name, __('Reset your TayonSign password'), [
                'heading' => __('Reset your password'),
                'lines' => [__('Hi :name,', ['name' => $user->name]), __('We received a request to reset your TayonSign password. Click the button below to choose a new one. The link expires in 60 minutes.')],
                'button' => [__('Reset password'), $url],
                'note' => __("If you didn't ask for this, you can ignore this email."),
            ]);
        } finally {
            App::setLocale($prev);
        }
    }

    /** The "it's me" link that links an existing account to a Tayon login. */
    public function tayonLinkConfirm(User $user, string $url): void
    {
        $prev = App::getLocale();
        App::setLocale($user->locale ?: $prev);
        try {
            $this->queue('tayon_link', $user->email, $user->name, __('Confirm linking your TayonSign account to Tayon'), [
                'heading' => __('Link your account to Tayon'),
                'lines' => [__('Hi :name,', ['name' => $user->name]), __('Someone opened TayonSign from Tayon with :email and asked to link it to your existing TayonSign account. If it was you, click the button below in the same browser. The link expires in 30 minutes.', ['email' => $user->email])],
                'button' => [__('Link my account'), $url],
                'note' => __("If you didn't ask for this, ignore this email. Nothing changes without this link."),
            ]);
        } finally {
            App::setLocale($prev);
        }
    }

    public function emailChangeCode(User $user, string $newEmail, string $code): void
    {
        $this->queue('email_change_code', $newEmail, $user->name, __('Your TayonSign verification code: :code', ['code' => $code]), [
            'heading' => __('Confirm your new email'),
            'lines' => [__('Use this code to confirm :email as the email address of your TayonSign account:', ['email' => $newEmail])],
            'code' => $code,
            'note' => __('The code expires in :m minutes. If you did not request it, ignore this email.', ['m' => config('simplesign.links.otp_ttl_minutes')]),
        ]);
    }

    // ---- recipients ---------------------------------------------------------------------------

    public function invite(Recipient $r, string $token, bool $reminder = false): void
    {
        $e = $r->envelope;
        $this->as($e, function () use ($r, $e, $token, $reminder) {
            $lines = [$reminder
                ? __(':sender is waiting for your signature on “:title”.', ['sender' => $e->senderLabel(), 'title' => $e->title])
                : __(':sender sent you “:title” to review and sign.', ['sender' => $e->senderLabel(), 'title' => $e->title])];
            $this->queue($reminder ? 'reminder' : 'invite', $r->email, $r->name,
                $reminder ? __('Reminder: “:title” is waiting for your signature', ['title' => $e->title]) : __(':sender sent you “:title” to sign', ['sender' => $e->senderLabel(), 'title' => $e->title]), [
                    'heading' => $reminder ? __('Your signature is still needed') : __('You have a document to sign'),
                    'lines' => $lines,
                    'quote' => $e->message,
                    'quote_by' => $e->senderLabel(),
                    'button' => [__('Review and sign'), route('sign.show', $token)],
                    'note' => trim(($e->expires_at ? __('This request expires on :date.', ['date' => $e->expires_at->timezone('UTC')->format('M j, Y')]).' ' : '').__('This link is personal to you; do not forward this email.')),
                    'report' => $r,
                ], $e, $r, $e->ownerEmail(), suppressible: true);
            $this->audit->record($e, $reminder ? 'reminder_sent' : 'invitation_sent', ['to' => $this->maskEmail($r->email)], null, 'system');
        });
    }

    public function recipientCode(Recipient $r, string $code): void
    {
        $e = $r->envelope;
        $this->as($e, fn () => $this->queue('recipient_code', $r->email, $r->name, __('Your access code for “:title”: :code', ['title' => $e->title, 'code' => $code]), [
            'heading' => __('Your access code'),
            'lines' => [__(':sender asked TayonSign to confirm your email before you open “:title”.', ['sender' => $e->senderLabel(), 'title' => $e->title])],
            'code' => $code,
            'note' => __('The code expires in :m minutes.', ['m' => config('simplesign.links.otp_ttl_minutes')]),
        ], $e, $r));
    }

    public function ccNotice(Recipient $r): void
    {
        $e = $r->envelope;
        $this->as($e, function () use ($r, $e) {
            $this->queue('cc_notice', $r->email, $r->name, __(':sender sent “:title” for signature', ['sender' => $e->senderLabel(), 'title' => $e->title]), [
                'heading' => __('You will get a copy'),
                'lines' => [__(':sender added you as a copy recipient of “:title”. You will receive the completed document when everyone has signed.', ['sender' => $e->senderLabel(), 'title' => $e->title])],
                'quote' => $e->message,
                'quote_by' => $e->senderLabel(),
                'report' => $r,
            ], $e, $r, $e->ownerEmail(), suppressible: true);
            $this->audit->record($e, 'cc_notified', ['to' => $this->maskEmail($r->email)], null, 'system');
        });
    }

    public function copyLink(Recipient $r): void
    {
        $e = $r->envelope;
        $this->as($e, function () use ($r, $e) {
            $this->queue('copy_link', $r->email, $r->name, __('Your copy of “:title”', ['title' => $e->title]), [
                'heading' => __('Download your copy'),
                'lines' => [__('Here is a fresh link to the completed “:title”.', ['title' => $e->title])],
                'button' => [__('Download the signed PDF'), $this->participantLink($r, 'final')],
                'button2' => [__('Certificate of Completion'), $this->participantLink($r, 'certificate')],
                'note' => $this->linkNote($e),
            ], $e, $r);
            $this->audit->record($e, 'copy_link_sent', ['to' => $this->maskEmail($r->email)], null, 'system');
        });
    }

    // ---- sender -------------------------------------------------------------------------------

    public function signerCompleted(Envelope $e, Recipient $r): void
    {
        $this->toOwner($e, 'signer_completed', __(':name signed “:title”', ['name' => $r->name, 'title' => $e->title]), [
            'heading' => __(':name signed', ['name' => $r->name]),
            'lines' => [__(':name (:email) signed “:title”.', ['name' => $r->name, 'email' => $r->email, 'title' => $e->title])],
            'button' => [__('See progress'), route('envelopes.show', $e)],
        ]);
    }

    public function completed(Envelope $e): void
    {
        $this->as($e, function () use ($e) {
            foreach ($e->recipients as $r) {
                $this->queue('completed', $r->email, $r->name, __('Completed: “:title”', ['title' => $e->title]), [
                    'heading' => __('Everyone has signed'),
                    'lines' => [__('“:title” is complete. Download your copy and keep it for your records.', ['title' => $e->title])],
                    'button' => [__('Download the signed PDF'), $this->participantLink($r, 'final')],
                    'button2' => [__('Certificate of Completion'), $this->participantLink($r, 'certificate')],
                    'verify' => $e,
                    'note' => $this->linkNote($e),
                ], $e, $r);
            }
            $this->queue('completed', (string) $e->ownerEmail(), $e->senderLabel(), __('Completed: “:title”', ['title' => $e->title]), [
                'heading' => __('Everyone has signed'),
                'lines' => [__('“:title” is complete. The signed PDF and the Certificate of Completion are ready.', ['title' => $e->title])],
                'button' => [__('Open the document'), route('envelopes.show', $e)],
                'verify' => $e,
            ], $e);
            $this->audit->record($e, 'completion_emailed', ['recipients' => $e->recipients->count() + 1], null, 'system');
        });
    }

    public function declined(Envelope $e, Recipient $by): void
    {
        $this->toOwner($e, 'declined', __(':name declined to sign “:title”', ['name' => $by->name, 'title' => $e->title]), [
            'heading' => __('Signing was declined'),
            'lines' => [__(':name declined to sign “:title”. The request is closed and nobody else can sign it.', ['name' => $by->name, 'title' => $e->title])],
            'quote' => $by->decline_reason,
            'quote_by' => $by->name,
            'button' => [__('Open the document'), route('envelopes.show', $e)],
        ]);
        $this->as($e, function () use ($e, $by) {
            foreach ($e->signers->where('id', '!=', $by->id)->whereIn('status', ['signed', 'sent', 'viewed']) as $r) {
                $this->queue('declined_notice', $r->email, $r->name, __('“:title” was declined', ['title' => $e->title]), [
                    'heading' => __('This signing request is closed'),
                    'lines' => [__(':name declined to sign “:title”, so the request was closed. No further action is needed from you.', ['name' => $by->name, 'title' => $e->title])],
                ], $e, $r);
            }
        });
    }

    public function voided(Envelope $e): void
    {
        $this->as($e, function () use ($e) {
            foreach ($e->recipients->whereNotNull('sent_at') as $r) {
                $this->queue('voided', $r->email, $r->name, __('“:title” was cancelled', ['title' => $e->title]), [
                    'heading' => __('This signing request was cancelled'),
                    'lines' => [__(':sender cancelled “:title”. The signing link no longer works.', ['sender' => $e->senderLabel(), 'title' => $e->title])],
                    'quote' => $e->void_reason,
                    'quote_by' => $e->senderLabel(),
                ], $e, $r);
            }
        });
    }

    public function expired(Envelope $e): void
    {
        $this->toOwner($e, 'expired', __('“:title” expired before everyone signed', ['title' => $e->title]), [
            'heading' => __('The signing request expired'),
            'lines' => [__('“:title” reached its expiry date before all signers finished. You can send it again from your documents.', ['title' => $e->title])],
            'button' => [__('Open the document'), route('envelopes.show', $e)],
        ]);
    }

    public function held(Envelope $e): void
    {
        $this->toOwner($e, 'held', __('“:title” is being reviewed', ['title' => $e->title]), [
            'heading' => __('Your document is under a quick review'),
            'lines' => [
                __('To protect people from spam and phishing, our automatic checks paused “:title” before it was emailed.', ['title' => $e->title]),
                __('A person will review it shortly. If it is fine, it will be sent automatically and you will get an email.'),
            ],
        ]);
    }

    public function released(Envelope $e): void
    {
        $this->toOwner($e, 'released', __('“:title” was sent', ['title' => $e->title]), [
            'heading' => __('Review finished'),
            'lines' => [__('“:title” passed the review and was sent to the signers.', ['title' => $e->title])],
            'button' => [__('See progress'), route('envelopes.show', $e)],
        ]);
    }

    /** Deletion is never silent: owner (and, for completed documents, every participant) is told first. */
    public function retentionNotice(Envelope $e, string $kind, \DateTimeInterface $purgeAt): void
    {
        $date = $purgeAt->format('M j, Y');
        $lines = match ($kind) {
            'draft_inactive' => [__('Your draft “:title” has not been used for :d days. It will be deleted on :date.', ['title' => $e->title, 'd' => config('simplesign.retention.draft_days'), 'date' => $date]), __('Open it before then to keep it.')],
            'closed_retention' => [__('The files of “:title” (:status) will be deleted on :date. The record of what happened (dates, hashes and audit trail) is kept so it can still be verified.', ['title' => $e->title, 'status' => $e->statusLabel(), 'date' => $date])],
            default => [__('The owner asked to delete “:title”. The files will be deleted on :date. Download your copy before then if you need it.', ['title' => $e->title, 'date' => $date]), __('The record of the signing (dates, hashes and audit trail) is kept, so the document can still be verified.')],
        };
        $this->toOwner($e, 'retention_notice', __('“:title” will be deleted on :date', ['title' => $e->title, 'date' => $date]), [
            'heading' => __('Scheduled deletion'),
            'lines' => $lines,
            'button' => [__('Open the document'), route('envelopes.show', $e)],
        ]);
        if ($kind === 'owner' && $e->isCompleted()) {
            $this->as($e, function () use ($e, $lines, $date) {
                foreach ($e->recipients as $r) {
                    $this->queue('retention_notice', $r->email, $r->name, __('“:title” will be deleted on :date', ['title' => $e->title, 'date' => $date]), [
                        'heading' => __('Download your copy'),
                        'lines' => $lines,
                        'button' => [__('Download the signed PDF'), $this->participantLink($r, 'final')],
                        'button2' => [__('Certificate of Completion'), $this->participantLink($r, 'certificate')],
                    ], $e, $r);
                }
            });
        }
        $this->audit->record($e, 'retention_notice', ['kind' => $kind, 'purge_at' => $purgeAt->format('c')], null, 'system');
    }

    public function exportReady(User $user, Export $export): void
    {
        $this->queue('export_ready', $user->email, $user->name, __('Your TayonSign export is ready'), [
            'heading' => __('Your export is ready'),
            'lines' => [__('Your archive with :n document(s), their certificates and audit trails is ready.', ['n' => $export->envelopes])],
            'button' => [__('Download the archive'), route('account.export.download', $export->uuid)],
            'note' => __('The archive is available for :d days.', ['d' => config('simplesign.retention.export_ttl_days')]),
        ]);
    }

    // ---- helpers ------------------------------------------------------------------------------

    public function participantLink(Recipient $r, string $file): string
    {
        return URL::temporarySignedRoute('files.participant', now()->addDays((int) config('simplesign.links.download_ttl_days')), ['recipient' => $r->uuid, 'file' => $file]);
    }

    protected function linkNote(Envelope $e): string
    {
        return __('For your security, download links expire after :d days. You can always get a new one from the verification page: :url', ['d' => config('simplesign.links.download_ttl_days'), 'url' => $e->verifyUrl()]);
    }

    protected function toOwner(Envelope $e, string $type, string $subject, array $data): void
    {
        $this->as($e, fn () => $this->queue($type, (string) $e->ownerEmail(), $e->senderLabel(), $subject, $data, $e));
    }

    protected function as(Envelope $e, callable $fn): void
    {
        $prev = App::getLocale();
        App::setLocale($e->locale ?: 'en');
        try {
            $fn();
        } finally {
            App::setLocale($prev);
        }
    }

    public function maskEmail(string $email): string
    {
        [$u, $d] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($u, 0, 2).str_repeat('•', max(1, min(6, mb_strlen($u) - 2))).'@'.$d;
    }

    protected function queue(string $type, string $to, ?string $toName, string $subject, array $data, ?Envelope $e = null, ?Recipient $r = null, ?string $replyTo = null, bool $suppressible = false): EmailLog
    {
        $to = mb_strtolower(trim($to));
        $html = view('emails.message', $data + ['subject' => $subject, 'recipient' => $r, 'envelope' => $e])->render();
        $log = EmailLog::create([
            'envelope_id' => $e?->id,
            'recipient_id' => $r?->id,
            'type' => $type,
            'to_email' => $to,
            'to_name' => $toName ? mb_substr($toName, 0, 120) : null,
            'reply_to' => $replyTo,
            'subject' => mb_substr($subject, 0, 255),
            'html' => $html,
            'status' => 'queued',
        ]);
        if ($suppressible && Suppression::blocks($to, $e?->ownerEmail())) {
            $log->forceFill(['status' => 'suppressed'])->save();

            return $log;
        }
        SendMailJob::dispatch($log->id);

        return $log;
    }
}
