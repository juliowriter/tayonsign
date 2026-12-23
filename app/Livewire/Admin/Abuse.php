<?php

namespace App\Livewire\Admin;

use App\Models\AbuseReport;
use App\Models\AdminAction;
use App\Models\Envelope;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Abuse extends Component
{
    public function resolve(int $id, string $resolution): void
    {
        $r = AbuseReport::findOrFail($id);
        $r->forceFill(['status' => 'resolved', 'resolution' => mb_substr($resolution, 0, 32), 'resolved_by' => auth()->id(), 'resolved_at' => now()])->save();
        AdminAction::log('abuse.resolve', 'abuse_report', $r->id, ['resolution' => $resolution]);
    }

    public function render()
    {
        return view('livewire.admin.abuse', [
            'held' => Envelope::where('status', Envelope::HELD)->with('user:id,email')->latest('updated_at')->get(),
            'reports' => AbuseReport::with('envelope:id,uuid,title,sender_email,status')->where('status', 'open')->latest()->get(),
            'recent' => AbuseReport::with('envelope:id,uuid,title')->where('status', 'resolved')->latest('resolved_at')->limit(20)->get(),
        ])->title(__('Abuse queue'));
    }
}
