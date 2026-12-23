<?php

namespace App\Livewire\Admin;

use App\Models\AdminAction;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class UserShow extends Component
{
    #[Locked]
    public int $userId;

    public function mount(User $user): void
    {
        $this->userId = $user->id;
    }

    protected function user(): User
    {
        return User::findOrFail($this->userId);
    }

    public function toggleBlock(): void
    {
        $u = $this->user();
        if ($u->id === auth()->id()) {
            return;
        }
        $u->update(['status' => $u->isBlocked() ? 'active' : 'blocked']);
        if ($u->isBlocked()) {
            $u->forceFill(['remember_token' => null])->save();
        }
        AdminAction::log($u->isBlocked() ? 'block' : 'unblock', 'user', $u->id, ['email' => $u->email]);
        $this->dispatch('toast', type: 'success', text: $u->isBlocked() ? __('User blocked') : __('User unblocked'));
    }

    public function toggleAdmin(): void
    {
        $u = $this->user();
        if ($u->id === auth()->id()) {
            return;
        }
        $u->forceFill(['is_admin' => ! $u->is_admin])->save();
        AdminAction::log($u->is_admin ? 'promote' : 'demote', 'user', $u->id, ['email' => $u->email]);
        $this->dispatch('toast', type: 'success', text: __('Saved'));
    }

    public function deleteUser()
    {
        $u = $this->user();
        if ($u->id === auth()->id()) {
            return;
        }
        AdminAction::log('delete', 'user', $u->id, ['email' => $u->email, 'name' => $u->name]);
        // keep the signed records: ownership falls back to the account email
        \App\Models\Envelope::where('user_id', $u->id)->update(['user_id' => null, 'guest_token' => null, 'sender_email' => $u->email, 'sender_verified_at' => now()]);
        foreach ($u->templates as $t) {
            app(\App\Services\Templates::class)->delete($t);
        }
        $u->delete();
        session()->flash('toast', __('User deleted'));

        return $this->redirect(route('admin.users'));
    }

    public function render()
    {
        $u = $this->user();

        return view('livewire.admin.user-show', [
            'u' => $u,
            'envelopes' => $u->envelopes()->with('recipients:id,envelope_id,role,status')->latest()->limit(50)->get(),
            'templates' => $u->templates()->latest()->limit(20)->get(),
            'actions' => AdminAction::with('admin:id,name')->where('target_type', 'user')->where('target_id', $u->id)->latest()->limit(20)->get(),
            'stats' => [
                'sent' => $u->envelopes()->whereNotNull('sent_at')->count(),
                'completed' => $u->envelopes()->where('status', 'completed')->count(),
                'templates' => $u->templates()->count(),
            ],
        ])->title($u->name);
    }
}
