<?php

namespace App\Livewire\Admin;

use App\Models\Envelope;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Envelopes extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: 'all')]
    public string $status = 'all';

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $list = Envelope::with(['user:id,name,email', 'recipients:id,envelope_id,role,status'])
            ->when($this->status !== 'all', fn ($q) => $q->where('status', $this->status))
            ->when(trim($this->q) !== '', function ($q) {
                $like = '%'.addcslashes(trim($this->q), '%_\\').'%';
                $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('sender_email', 'like', $like)->orWhere('verification_id', strtoupper(trim($this->q)))
                    ->orWhere('uuid', trim($this->q))->orWhereHas('recipients', fn ($r) => $r->where('email', 'like', $like)));
            })
            ->latest()->paginate(30);

        return view('livewire.admin.envelopes', ['list' => $list])->title(__('Envelopes'));
    }
}
