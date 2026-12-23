<?php

namespace App\Services;

use App\Jobs\FinalizeEnvelopeJob;
use App\Models\Envelope;
use App\Models\Export;
use App\Models\RetentionNotice;
use Illuminate\Support\Facades\Log;

/** Scheduled housekeeping. Nothing that matters is ever deleted without notice, and a tombstone stays. */
class Lifecycle
{
    public function __construct(protected EnvelopeService $envelopes, protected Notifier $notify, protected Vault $vault, protected AuditLog $audit) {}

    public function sendReminders(): int
    {
        $n = 0;
        Envelope::where('status', Envelope::SENT)->where('reminder_max', '>', 0)->with('recipients')->chunkById(100, function ($list) use (&$n) {
            foreach ($list as $e) {
                foreach ($e->recipients->where('role', 'signer')->whereIn('status', ['sent', 'viewed']) as $r) {
                    if ($r->reminders_sent >= $e->reminder_max || ! $r->sent_at) {
                        continue;
                    }
                    $from = $r->last_reminded_at ?? $r->sent_at;
                    $gap = $r->reminders_sent === 0 ? $e->reminder_first_days : $e->reminder_every_days;
                    if ($gap > 0 && $from->copy()->addDays($gap)->isPast() && (! $e->expires_at || $e->expires_at->isFuture())) {
                        $n += (int) $this->envelopes->remind($e, $r, automatic: true);
                    }
                }
            }
        });

        return $n;
    }

    public function expire(): int
    {
        $n = 0;
        Envelope::where('status', Envelope::SENT)->whereNotNull('expires_at')->where('expires_at', '<', now())->chunkById(100, function ($list) use (&$n) {
            foreach ($list as $e) {
                $this->envelopes->expire($e);
                $n++;
            }
        });

        return $n;
    }

    /** Re-dispatch finalization for envelopes stuck after the last signature (e.g. TSA outage). */
    public function finalizeWatchdog(): int
    {
        $n = 0;
        Envelope::where('status', Envelope::SENT)->with('recipients')->where('updated_at', '<', now()->subMinutes(15))->chunkById(100, function ($list) use (&$n) {
            foreach ($list as $e) {
                if ($e->signers->isNotEmpty() && $e->signers->every(fn ($s) => $s->status === 'signed')) {
                    FinalizeEnvelopeJob::dispatch($e->id);
                    $n++;
                }
            }
        });

        return $n;
    }

    /** Announce, then (after the notice period) purge files. Rows, hashes and audit trails stay. */
    public function retention(): array
    {
        $cfg = config('simplesign.retention');
        $noticed = 0;
        $purged = 0;

        // 1. drafts without activity
        Envelope::where('status', Envelope::DRAFT)->whereNull('purged_at')->whereNull('delete_requested_at')
            ->where('last_activity_at', '<', now()->subDays($cfg['draft_days'] - $cfg['notice_days']))
            ->chunkById(100, function ($list) use (&$noticed, $cfg) {
                foreach ($list as $e) {
                    $noticed += (int) $this->notice($e, 'draft_inactive', $cfg['notice_days']);
                }
            });

        // 2. closed without completion (declined / voided / expired)
        Envelope::whereIn('status', Envelope::CLOSED)->whereNull('purged_at')->whereNull('delete_requested_at')
            // closed_at is set once when the envelope closes (later saves, e.g. admin actions, do not move it)
            ->where('closed_at', '<', now()->subDays($cfg['closed_days'] - $cfg['notice_days']))
            ->chunkById(100, function ($list) use (&$noticed, $cfg) {
                foreach ($list as $e) {
                    $noticed += (int) $this->notice($e, 'closed_retention', $cfg['notice_days']);
                }
            });

        // 3. due purges (notices whose date passed, and owner deletions after the grace period)
        foreach (RetentionNotice::whereNull('done_at')->where('purge_at', '<=', now())->get() as $notice) {
            $e = Envelope::find($notice->envelope_id);
            if (! $e || $e->purged_at) {
                $notice->forceFill(['done_at' => now()])->save();

                continue;
            }
            // activity after the notice cancels a draft purge
            if ($notice->kind === 'draft_inactive' && ($e->status !== Envelope::DRAFT || $e->last_activity_at->gt($notice->notified_at))) {
                $notice->delete();

                continue;
            }
            $this->purge($e, $notice->kind);
            $notice->forceFill(['done_at' => now()])->save();
            $purged++;
        }

        // 4. expired exports
        foreach (Export::where('status', 'ready')->where('expires_at', '<', now())->get() as $x) {
            if ($x->path) {
                $this->vault->delete($x->path);
            }
            $x->forceFill(['status' => 'expired', 'path' => null])->save();
        }

        // 5. stray temp files
        foreach (glob(storage_path('app/private/tmp/*')) ?: [] as $f) {
            if (is_file($f) && filemtime($f) < time() - 86400) {
                @unlink($f);
            }
        }

        return ['noticed' => $noticed, 'purged' => $purged];
    }

    protected function notice(Envelope $e, string $kind, int $days): bool
    {
        if (RetentionNotice::where('envelope_id', $e->id)->where('kind', $kind)->exists()) {
            return false;
        }
        $purgeAt = now()->addDays($days);
        RetentionNotice::create(['envelope_id' => $e->id, 'kind' => $kind, 'notified_at' => now(), 'purge_at' => $purgeAt]);
        if ($e->ownerEmail() && $e->sender_verified_at) {
            $this->notify->retentionNotice($e, $kind, $purgeAt);
        }

        return true;
    }

    /** Owner asked to delete: tell everyone, keep a download window, then purge. */
    public function requestDeletion(Envelope $e): void
    {
        $grace = (int) config('simplesign.retention.owner_delete_grace_days');
        $purgeAt = $e->isCompleted() ? now()->addDays($grace) : now();
        $e->forceFill(['delete_requested_at' => now(), 'delete_reason' => 'owner', 'purge_after' => $purgeAt])->save();
        $this->audit->record($e, 'delete_requested', ['purge_after' => $purgeAt->toIso8601String()]);
        RetentionNotice::updateOrCreate(['envelope_id' => $e->id, 'kind' => 'owner'], ['notified_at' => now(), 'purge_at' => $purgeAt, 'done_at' => null]);
        if ($e->isCompleted()) {
            $this->notify->retentionNotice($e->load('recipients'), 'owner', $purgeAt);
        } else {
            if ($e->isOpen() || $e->status === Envelope::HELD) {
                $this->envelopes->void($e, __('The sender deleted this request.'));
            }
            $this->purge($e->fresh(), 'owner');
        }
    }

    public function purge(Envelope $e, string $why): void
    {
        $this->vault->deleteDir($e->uuid);
        $e->forceFill(['purged_at' => now(), 'delete_reason' => $e->delete_reason ?: $why, 'final_path' => null, 'certificate_path' => null])->save();
        $e->documents()->update(['path' => null]);
        $this->audit->record($e, 'purged', ['reason' => $why, 'kept' => 'envelope record, document hashes, audit trail'], null, 'system');
        Log::info('envelope purged', ['envelope' => $e->uuid, 'reason' => $why]);
    }
}
