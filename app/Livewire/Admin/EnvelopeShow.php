<?php

namespace App\Livewire\Admin;

use App\Models\AdminAction;
use App\Models\Envelope;
use App\Models\SenderFlag;
use App\Services\AuditLog;
use App\Services\EnvelopeService;
use App\Support\AuditText;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class EnvelopeShow extends Component
{
    #[Locked]
    public int $envelopeId;

    public string $reason = '';

    public string $voidReason = '';

    public function mount(Envelope $envelope): void
    {
        $this->envelopeId = $envelope->id;
    }

    protected function envelope(): Envelope
    {
        return Envelope::with(['recipients', 'documents', 'user'])->findOrFail($this->envelopeId);
    }

    public function release(EnvelopeService $svc): void
    {
        $e = $this->envelope();
        $svc->release($e);
        AdminAction::log('envelope.release', 'envelope', $e->id);
        $this->dispatch('toast', type: 'success', text: __('Released and sent.'));
    }

    public function void(EnvelopeService $svc): void
    {
        $this->validate(['voidReason' => 'required|string|min:3|max:500']);
        $e = $this->envelope();
        $svc->void($e, $this->voidReason);
        AdminAction::log('envelope.void', 'envelope', $e->id, ['reason' => $this->voidReason]);
        $this->dispatch('toast', type: 'success', text: __('Voided.'));
    }

    public function flagSender(string $status): void
    {
        $e = $this->envelope();
        $email = mb_strtolower((string) $e->ownerEmail());
        if (! in_array($status, ['blocked', 'trusted', 'none'], true) || ! $email) {
            return;
        }
        if ($status === 'none') {
            $wasBlocked = SenderFlag::where('email', $email)->where('status', 'blocked')->exists();
            SenderFlag::where('email', $email)->delete();
            // undo what "Block sender" did to the account, so clearing the flag really unblocks the sender
            if ($wasBlocked && $e->user && $e->user->status === 'blocked') {
                $e->user->forceFill(['status' => 'active'])->save();
            }
        } else {
            SenderFlag::updateOrCreate(['email' => $email], ['status' => $status, 'admin_id' => auth()->id(), 'reason' => 'from envelope '.$e->uuid]);
        }
        if ($status === 'blocked' && $e->user) {
            $e->user->forceFill(['status' => 'blocked', 'remember_token' => null])->save();
        }
        AdminAction::log('sender.'.$status, 'envelope', $e->id, ['email' => $email]);
        $this->dispatch('toast', type: 'success', text: __('Saved.'));
    }

    /** Break-glass: open the content with a recorded reason. */
    public function openFile(string $file)
    {
        $this->validate(['reason' => 'required|string|min:10|max:300'], [], ['reason' => __('reason')]);

        // the reason travels in the session, never in the URL (URLs end up in web server logs)
        $grant = \Illuminate\Support\Str::random(32);
        session(['ss_break_glass.'.$grant => ['envelope' => $this->envelope()->id, 'file' => $file, 'reason' => $this->reason, 'admin' => auth()->id(), 'expires' => time() + 120]]);

        return $this->redirect(route('admin.envelopes.file', [$this->envelope(), $file]).'?grant='.$grant);
    }

    public function render()
    {
        $e = $this->envelope();

        return view('livewire.admin.envelope-show', [
            'e' => $e,
            'events' => $e->events()->get(),
            'text' => new AuditText,
            'chain' => app(AuditLog::class)->verify($e),
            'flag' => SenderFlag::where('email', mb_strtolower((string) $e->ownerEmail()))->first(),
            'reports' => \App\Models\AbuseReport::where('envelope_id', $e->id)->latest()->get(),
            'emails' => \App\Models\EmailLog::where('envelope_id', $e->id)->latest()->limit(50)->get(),
        ])->title($e->title);
    }
}
