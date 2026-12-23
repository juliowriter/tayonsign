<?php

namespace App\Livewire\Admin;

use App\Jobs\SendMailJob;
use App\Models\EmailLog;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Emails extends Component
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

    public function retry(int $id): void
    {
        $m = EmailLog::findOrFail($id);
        if ($m->status === 'failed') {
            $m->forceFill(['status' => 'queued', 'error' => null])->save();
            SendMailJob::dispatch($m->id);
            \App\Models\AdminAction::log('email.retry', 'email_log', $m->id, ['type' => $m->type]);
        }
    }

    public function render()
    {
        $list = EmailLog::query()
            ->when($this->status !== 'all', fn ($q) => $q->where('status', $this->status))
            ->when(trim($this->q) !== '', fn ($q) => $q->where('to_email', 'like', '%'.addcslashes(trim($this->q), '%_\\').'%'))
            ->latest()->paginate(50);

        return view('livewire.admin.emails', ['list' => $list])->title(__('Email log'));
    }
}
