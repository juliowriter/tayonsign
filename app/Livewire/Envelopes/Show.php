<?php

namespace App\Livewire\Envelopes;

use App\Jobs\PushToTayonJob;
use App\Models\Envelope;
use App\Services\AuditLog;
use App\Services\EnvelopeService;
use App\Services\Lifecycle;
use App\Services\Templates;
use App\Support\AuditText;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public string $uuid;

    public string $voidReason = '';

    public string $confirmTitle = '';

    public string $templateName = '';

    public function mount(Envelope $envelope): void
    {
        abort_unless($envelope->isOwnedByVisitor(), 404);
        if ($envelope->isDraft() && ! $envelope->isPurged()) {
            $this->redirectRoute('envelopes.edit', $envelope);

            return;
        }
        $this->uuid = $envelope->uuid;
        $this->templateName = $envelope->title;
    }

    protected function envelope(): Envelope
    {
        $e = Envelope::where('uuid', $this->uuid)->firstOrFail();
        abort_unless($e->isOwnedByVisitor(), 404);

        return $e;
    }

    public function remind(string $recipientUuid, EnvelopeService $svc): void
    {
        $e = $this->envelope();
        $r = $e->recipients()->where('uuid', $recipientUuid)->firstOrFail();
        $key = 'remind:'.$r->id;
        if (RateLimiter::tooManyAttempts($key, 1)) {
            $this->dispatch('toast', type: 'info', text: __('A reminder was sent recently. Try again later.'));

            return;
        }
        if ($svc->remind($e, $r)) {
            RateLimiter::hit($key, 3600 * 6);
            $this->dispatch('toast', type: 'success', text: __('Reminder sent to :name.', ['name' => $r->name]));
        }
    }

    public function void(EnvelopeService $svc): void
    {
        $this->validate(['voidReason' => 'required|string|min:3|max:500'], [], ['voidReason' => __('reason')]);
        $svc->void($this->envelope(), $this->voidReason);
        $this->voidReason = '';
        $this->dispatch('toast', type: 'success', text: __('The request was cancelled and recipients were told.'));
    }

    public function requestDelete(Lifecycle $life)
    {
        $e = $this->envelope();
        if (mb_strtolower(trim($this->confirmTitle)) !== mb_strtolower(trim($e->title))) {
            $this->addError('confirmTitle', __('Type the document name exactly to confirm.'));

            return null;
        }
        $life->requestDeletion($e);
        session()->flash('toast', $e->isCompleted()
            ? __('Deletion scheduled. Everyone involved was emailed and can download a copy for :d days.', ['d' => config('simplesign.retention.owner_delete_grace_days')])
            : __('Deleted.'));

        return $this->redirectRoute('envelopes.index');
    }

    public function cancelDelete(AuditLog $audit): void
    {
        $e = $this->envelope();
        if ($e->delete_requested_at && ! $e->purged_at) {
            $e->forceFill(['delete_requested_at' => null, 'purge_after' => null, 'delete_reason' => null])->save();
            \App\Models\RetentionNotice::where('envelope_id', $e->id)->where('kind', 'owner')->whereNull('done_at')->delete();
            $audit->record($e, 'delete_requested', ['cancelled' => true]);
            $this->dispatch('toast', type: 'success', text: __('Deletion cancelled.'));
        }
    }

    /** The owner is also a signer: open their signing session from here (identity already proven to us). */
    public function signNow(AuditLog $audit)
    {
        $e = $this->envelope();
        $me = $this->ownerAsSigner($e);
        if (! $me || ! $e->isOpen() || ! in_array($me->status, ['sent', 'viewed'], true)) {
            $this->dispatch('toast', type: 'info', text: __('It is not your turn to sign yet.'));

            return null;
        }
        $token = $me->issueToken(); // replaces the emailed link: only one live link per signer
        $audit->record($e, 'link_reissued', ['to' => app(\App\Services\Notifier::class)->maskEmail($me->email), 'via' => 'sender dashboard (email already verified)'], null, 'sender');

        return $this->redirect(route('sign.show', $token));
    }

    /** The signer record whose email is the owner's verified email (account email or confirmed guest email). */
    protected function ownerAsSigner(Envelope $e): ?\App\Models\Recipient
    {
        $email = mb_strtolower((string) (auth()->user()?->email ?: ($e->sender_verified_at ? $e->sender_email : '')));

        return $email ? $e->recipients->first(fn ($r) => $r->role === 'signer' && mb_strtolower($r->email) === $email) : null;
    }

    public function retryTayon(): void
    {
        $e = $this->envelope();
        if ($e->isCompleted() && $e->tayon_connection_id) {
            $e->forceFill(['tayon_push_status' => null])->save();
            PushToTayonJob::dispatch($e->id);
            $this->dispatch('toast', type: 'success', text: __('Saving to Tayon…'));
        }
    }

    public function saveAsTemplate(Templates $templates)
    {
        abort_unless(auth()->check(), 403);
        $e = $this->envelope();
        abort_if($e->isPurged(), 410);
        $this->validate(['templateName' => 'required|string|max:190']);
        $templates->fromEnvelope($e, trim($this->templateName));
        session()->flash('toast', __('Template saved.'));

        return $this->redirectRoute('templates.index');
    }

    public function render()
    {
        $e = $this->envelope()->load(['recipients', 'documents']);
        $finalizing = $e->isOpen() && $e->signers->isNotEmpty() && $e->signers->every(fn ($s) => $s->status === 'signed');

        $me = $this->ownerAsSigner($e);
        $waitingFor = $me && $me->status === 'pending'
            ? $e->signers->where('routing_order', '<', $me->routing_order)->where('status', '!=', 'signed')->pluck('name')->all() : [];

        return view('livewire.envelopes.show', [
            'envelope' => $e,
            'me' => $me,
            'waitingFor' => $waitingFor,
            'events' => $e->events()->get(),
            'text' => new AuditText,
            'chain' => app(AuditLog::class)->verify($e),
            'finalizing' => $finalizing,
        ])->title($e->title);
    }
}
