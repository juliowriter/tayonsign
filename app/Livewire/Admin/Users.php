<?php

namespace App\Livewire\Admin;

use App\Models\AdminAction;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Users extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $status = 'all';

    public function updating($f): void
    {
        $this->resetPage();
    }

    public function toggleBlock(int $id): void
    {
        $u = User::findOrFail($id);
        if ($u->id === auth()->id()) {
            return;
        }
        $u->update(['status' => $u->isBlocked() ? 'active' : 'blocked']);
        if ($u->isBlocked()) {
            $u->forceFill(['remember_token' => null])->save();
        }
        AdminAction::log($u->status === 'blocked' ? 'block' : 'unblock', 'user', $u->id, ['email' => $u->email]);
        $this->dispatch('toast', type: 'success', text: $u->isBlocked() ? __('User blocked') : __('User unblocked'));
    }

    public function render()
    {
        $s = $this->search !== '' ? '%'.str_replace(['%', '_'], ['\%', '\_'], $this->search).'%' : null;
        $users = User::withCount(['envelopes', 'templates'])
            ->when($s, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $s)->orWhere('email', 'like', $s)))
            ->when($this->status === 'blocked', fn ($q) => $q->where('status', 'blocked'))
            ->when($this->status === 'active', fn ($q) => $q->where('status', 'active'))
            ->when($this->status === 'admins', fn ($q) => $q->where('is_admin', true))
            ->latest()->paginate(25);

        return view('livewire.admin.users', compact('users'))->title(__('Users'));
    }
}
