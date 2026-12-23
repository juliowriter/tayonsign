<?php

namespace App\Livewire\Sign;

use App\Models\Disclosure;
use App\Models\Envelope;
use App\Models\Field;
use App\Models\Recipient;
use App\Models\RecipientOtp;
use App\Services\AuditLog;
use App\Services\EnvelopeService;
use App\Services\Notifier;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/** The signer's page (/s/{token}): no account. Access code → consent → fields → Finish. */
#[Layout('layouts.sign')]
class Session extends Component
{
    #[Locked]
    public string $token;

    public string $otp = '';

    public bool $otpSent = false;

    public bool $agree = false;

    public string $declineReason = '';

    public function mount(string $token, EnvelopeService $svc): void
    {
        $this->token = $token;
        $r = $this->recipient(false);
        if ($r && $r->envelope->isOpen() && in_array($r->status, ['sent', 'viewed'], true) && $this->otpPassed($r)) {
            $svc->recordView($r);
        }
    }

    protected function recipient(bool $fail = true): ?Recipient
    {
        $r = Recipient::findByToken($this->token);
        if ((! $r || ! $r->isSigner()) && $fail) {
            abort(404);
        }

        return $r && $r->isSigner() ? $r : null;
    }

    protected function otpPassed(Recipient $r): bool
    {
        return $r->auth !== 'email_otp' || session('ss_otp_'.$r->id) === true;
    }

    public function sendOtp(Notifier $notify, AuditLog $audit): void
    {
        $r = $this->recipient();
        $key = 'sign-otp:'.$r->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('otp', __('Too many codes requested. Try again in :m minutes.', ['m' => ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }
        RateLimiter::hit($key, 3600);
        $code = (string) random_int(100000, 999999);
        RecipientOtp::where('recipient_id', $r->id)->whereNull('used_at')->update(['used_at' => now()]);
        RecipientOtp::create(['recipient_id' => $r->id, 'code_hash' => hash('sha256', $code.config('app.key')), 'expires_at' => now()->addMinutes((int) config('simplesign.links.otp_ttl_minutes'))]);
        $notify->recipientCode($r, $code);
        $audit->record($r->envelope, 'otp_sent', ['to' => $notify->maskEmail($r->email)], $r);
        $this->otpSent = true;
    }

    public function verifyOtp(AuditLog $audit, EnvelopeService $svc): void
    {
        $r = $this->recipient();
        $o = RecipientOtp::where('recipient_id', $r->id)->whereNull('used_at')->where('expires_at', '>', now())->latest('id')->first();
        if (! $o || $o->attempts >= (int) config('simplesign.links.otp_max_attempts')) {
            $this->addError('otp', __('The code expired. Request a new one.'));

            return;
        }
        if (! hash_equals($o->code_hash, hash('sha256', preg_replace('/\D/', '', $this->otp).config('app.key')))) {
            $o->increment('attempts');
            $audit->record($r->envelope, 'otp_failed', [], $r);
            $this->addError('otp', __('That code is not right. Check the email and try again.'));

            return;
        }
        $o->forceFill(['used_at' => now()])->save();
        session(['ss_otp_'.$r->id => true]);
        $r->forceFill(['otp_verified_at' => $r->otp_verified_at ?? now()])->save();
        $audit->record($r->envelope, 'otp_verified', ['method' => 'email'], $r);
        $svc->recordView($r);
    }

    public function consent(EnvelopeService $svc): void
    {
        $r = $this->recipient();
        if (! $this->otpPassed($r) || ! $r->envelope->isOpen()) {
            return;
        }
        $this->resetErrorBag();
        if (! $this->agree) {
            $this->addError('agree', __('Please tick the box to agree to sign electronically, or decline below.'));

            return;
        }
        $svc->consent($r, Disclosure::current($r->envelope->locale));
    }

    public function adopt(string $kind, string $method, string $data, ?string $typed = null, ?string $font = null): array
    {
        $r = $this->recipient();
        if (! $this->otpPassed($r) || ! $r->consented_at || ! $r->envelope->isOpen() || $r->hasSigned()) {
            return ['ok' => false, 'error' => __('This document can no longer be signed.')];
        }
        if (RateLimiter::tooManyAttempts('adopt:'.$r->id, 30)) {
            return ['ok' => false, 'error' => __('Too many attempts. Wait a minute.')];
        }
        RateLimiter::hit('adopt:'.$r->id, 600);
        try {
            app(EnvelopeService::class)->adopt($r, $kind, $method, $data, $typed, in_array($font, ['dancing-script', 'great-vibes', 'caveat', 'homemade-apple'], true) ? $font : null);
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        return ['ok' => true];
    }

    public function finish(array $values, EnvelopeService $svc): array
    {
        $r = $this->recipient();
        if (! $this->otpPassed($r)) {
            return ['errors' => [__('Confirm your access code first.')]];
        }
        $errors = $svc->finishSigning($r, $values);

        return ['errors' => $errors];
    }

    public function decline(EnvelopeService $svc): void
    {
        $r = $this->recipient();
        if (! $this->otpPassed($r)) {
            return;
        }
        $this->validate(['declineReason' => 'required|string|min:2|max:1000'], [], ['declineReason' => __('reason')]);
        $svc->decline($r, $this->declineReason);
    }

    public function render()
    {
        $r = $this->recipient(false);
        if (! $r) {
            return view('livewire.sign.invalid')->title(__('Link not valid'));
        }
        $e = $r->envelope()->with(['documents', 'fields', 'signatures', 'recipients'])->first();
        $state = match (true) {
            $r->status === 'signed' => 'signed',
            $r->status === 'declined' || $e->status === Envelope::DECLINED => 'declined',
            $e->status === Envelope::HELD => 'held',
            in_array($e->status, [Envelope::VOIDED, Envelope::EXPIRED], true) => 'closed',
            $e->status !== Envelope::SENT => 'closed',
            ! $this->otpPassed($r) => 'otp',
            ! $r->consented_at => 'consent',
            default => 'sign',
        };
        $data = ['recipient' => $r, 'envelope' => $e, 'state' => $state];
        if ($state === 'consent') {
            $data['disclosure'] = Disclosure::current($e->locale);
        }
        if ($state === 'sign') {
            $fmt = app(EnvelopeService::class)->dateFormat($e->locale);
            $data['docs'] = $e->documents->map(fn ($d) => ['uuid' => $d->uuid, 'name' => $d->name, 'pages' => $d->pages, 'sizes' => $d->page_sizes,
                'url' => route('sign.document', [$this->token, $d->uuid])])->values();
            $data['fields'] = $e->fields->where('recipient_id', $r->id)->map(fn (Field $f) => [
                'uuid' => $f->uuid, 'type' => $f->type, 'page' => $f->page, 'x' => $f->x, 'y' => $f->y, 'w' => $f->w, 'h' => $f->h,
                'required' => $f->required, 'label' => $f->label ?: Field::typeLabel($f->type), 'choices' => $f->options['choices'] ?? [],
                'doc' => $e->documents->firstWhere('id', $f->document_id)?->uuid,
                'auto' => in_array($f->type, ['date', 'name', 'email'], true),
                'prefill' => match ($f->type) { 'date' => now()->timezone('UTC')->format($fmt), 'name' => $r->name, 'email' => $r->email, 'company' => (string) $r->company, default => '' },
            ])->values();
            $vault = app(\App\Services\Vault::class);
            $data['adopted'] = $e->signatures->where('recipient_id', $r->id)->sortBy('id')->keyBy('kind')
                ->map(fn ($s) => 'data:image/png;base64,'.base64_encode($vault->get($s->path)))->all();
            $parts = preg_split('/\s+/', trim($r->name));
            $data['initials'] = mb_strtoupper(implode('', array_map(fn ($p) => mb_substr($p, 0, 1), array_slice($parts, 0, 3))));
        }

        return view('livewire.sign.session', $data)->title($e->title);
    }
}
