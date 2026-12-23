<?php

namespace App\Livewire\Envelopes;

use App\Livewire\Concerns\ProtectsForm;
use App\Models\Envelope;
use App\Services\Notifier;
use App\Support\EmailCheck;
use App\Support\Visitor;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use ProtectsForm, WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(except: 'all')]
    public string $tab = 'all';

    #[Url(except: '')]
    public string $q = '';

    public string $email = '';

    public bool $linkSent = false;

    public function updatingTab(): void
    {
        $this->resetPage();
    }

    public function updatingQ(): void
    {
        $this->resetPage();
    }

    public function sendLink(Notifier $notify): void
    {
        $this->resetErrorBag();
        $this->email = mb_strtolower(trim($this->email));
        if (! $this->passesBotCheck('manage_link', 'email')) {
            return;
        }
        if (! EmailCheck::check($this->email)['ok']) {
            $this->addError('email', __('Enter a valid email address.'));

            return;
        }
        $key = 'manage-link:'.request()->ip();
        if (! RateLimiter::tooManyAttempts($key, 5)) {
            RateLimiter::hit($key, 3600);
            if (Envelope::whereNull('user_id')->where('sender_email', $this->email)->exists()) {
                $notify->manageLink($this->email);
            }
        }
        $this->linkSent = true;
    }

    public function forgetEmail(): void
    {
        Visitor::forgetVerifiedEmail();
    }

    public function render()
    {
        $base = Envelope::ownedByVisitor()->whereNull('purged_at')->where(fn ($q) => $q->whereNull('delete_requested_at')->orWhere('status', Envelope::COMPLETED));
        $counts = (clone $base)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $list = $base->with(['recipients'])
            ->when($this->tab === 'drafts', fn ($q) => $q->where('status', Envelope::DRAFT))
            ->when($this->tab === 'sent', fn ($q) => $q->whereIn('status', [Envelope::SENT, Envelope::HELD]))
            ->when($this->tab === 'completed', fn ($q) => $q->where('status', Envelope::COMPLETED))
            ->when($this->tab === 'closed', fn ($q) => $q->whereIn('status', Envelope::CLOSED))
            ->when(trim($this->q) !== '', fn ($q) => $q->where(function ($w) {
                $like = '%'.addcslashes(trim($this->q), '%_\\').'%';
                $w->where('title', 'like', $like)->orWhere('verification_id', strtoupper(trim($this->q)))
                    ->orWhereHas('recipients', fn ($r) => $r->where('email', 'like', $like)->orWhere('name', 'like', $like));
            }))
            ->orderByDesc('updated_at')->paginate(20);

        $myEmail = mb_strtolower((string) (auth()->user()?->email ?: Visitor::verifiedEmail()));

        return view('livewire.envelopes.index', [
            'myEmail' => $myEmail,
            'list' => $list,
            'counts' => $counts,
            'verifiedEmail' => auth()->check() ? null : Visitor::verifiedEmail(),
        ])->title(__('My documents'));
    }
}
