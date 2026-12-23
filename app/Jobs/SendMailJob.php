<?php

namespace App\Jobs;

use App\Models\EmailLog;
use App\Services\RexsetMailer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use RuntimeException;

class SendMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 6;

    public function __construct(public int $emailLogId)
    {
        $this->onQueue('mail');
    }

    public function backoff(): array
    {
        return [30, 120, 600, 1800, 3600];
    }

    public function handle(RexsetMailer $mailer): void
    {
        $log = EmailLog::find($this->emailLogId);
        if (! $log || $log->status === 'sent') {
            return;
        }
        // "‹Sender› via TayonSign" only for mail to other people; the owner gets their notices from TayonSign itself
        $e = $log->envelope_id ? $log->envelope : null;
        $fromName = $e && mb_strtolower((string) $e->ownerEmail()) !== $log->to_email ? mb_substr($e->senderLabel(), 0, 60).' via TayonSign' : null;
        $res = $mailer->deliver($log->to_email, $log->subject, $log->html, $log->to_name, $log->reply_to, $fromName);
        $log->attempts++;
        if ($res['ok']) {
            $log->forceFill(['status' => 'sent', 'sent_at' => now(), 'error' => null, 'html' => EmailLog::redact($log->html, $log->type)])->save();

            return;
        }
        $log->forceFill(['error' => $res['error']])->save();
        if ($res['retry'] && $this->attempts() < $this->tries) {
            throw new RuntimeException('Rexset temporary failure: '.$res['status']);
        }
        $log->forceFill(['status' => 'failed'])->save();
    }

    public function failed(\Throwable $e): void
    {
        EmailLog::whereKey($this->emailLogId)->where('status', 'queued')->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 400)]);
    }
}
