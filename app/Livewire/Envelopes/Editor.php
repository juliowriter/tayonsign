<?php

namespace App\Livewire\Envelopes;

use App\Livewire\Concerns\ProtectsForm;
use App\Models\Document;
use App\Models\Envelope;
use App\Models\Field;
use App\Models\Recipient;
use App\Models\SenderFlag;
use App\Models\SenderVerification;
use App\Services\AuditLog;
use App\Services\EnvelopeService;
use App\Services\Notifier;
use App\Services\Templates;
use App\Support\EmailCheck;
use App\Support\Visitor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/** Prepare a draft: documents, recipients (+ order), fields on the pages, message and sending. */
class Editor extends Component
{
    use ProtectsForm;

    #[Locked]
    public string $uuid;

    public string $step = 'recipients'; // documents | recipients | fields | send

    public string $title = '';

    public string $message = '';

    public string $routing = 'parallel';

    public array $recipients = [];

    /** untyped: an emptied number input sends "" (validated, then cast) */
    public $expiryDays = 30;

    public bool $reminders = true;

    public $reminderFirst = 2;

    public $reminderEvery = 3;

    public string $senderName = '';

    public string $senderEmail = '';

    public string $senderCode = '';

    public bool $codeSent = false;

    public string $templateName = '';

    public bool $useTayon = false;

    public function mount(Envelope $envelope): void
    {
        abort_unless($envelope->isOwnedByVisitor() && ! $envelope->isPurged(), 404);
        if (! $envelope->isDraft()) {
            $this->redirectRoute('envelopes.show', $envelope);

            return;
        }
        $this->uuid = $envelope->uuid;
        $this->title = $envelope->title;
        $this->message = (string) $envelope->message;
        $this->routing = $envelope->routing;
        $this->expiryDays = $envelope->expires_at ? max(1, (int) ceil(now()->diffInDays($envelope->expires_at))) : (int) config('simplesign.envelope.default_expiry_days');
        $this->reminders = $envelope->reminder_max > 0;
        $this->reminderFirst = $envelope->reminder_first_days ?: 2;
        $this->reminderEvery = $envelope->reminder_every_days ?: 3;
        $this->senderName = (string) ($envelope->sender_name ?: auth()->user()?->name);
        $this->senderEmail = (string) ($envelope->sender_email ?: auth()->user()?->email ?: Visitor::verifiedEmail());
        $this->useTayon = (bool) $envelope->tayon_connection_id;
        $this->loadRecipients($envelope);
        if (! $this->recipients) {
            $this->addRecipient();
        }
        $this->templateName = $envelope->title;
        $this->step = request('step') && in_array(request('step'), ['documents', 'recipients', 'fields', 'send'], true) ? request('step') : ($envelope->fields()->exists() ? 'fields' : 'recipients');
    }

    protected function envelope(): Envelope
    {
        $e = Envelope::where('uuid', $this->uuid)->firstOrFail();
        abort_unless($e->isOwnedByVisitor(), 404);
        abort_unless($e->isDraft(), 409);

        return $e;
    }

    protected function loadRecipients(Envelope $e): void
    {
        $this->recipients = $e->recipients()->get()->map(fn (Recipient $r) => [
            'uuid' => $r->uuid, 'name' => $r->name, 'email' => $r->email, 'company' => (string) $r->company,
            'role' => $r->role, 'order' => $r->routing_order, 'auth' => $r->auth, 'color' => $r->color,
            'tayon' => $r->tayon_contact_uid, 'template_role' => $r->template_role,
        ])->all();
    }

    // ---- recipients ---------------------------------------------------------------------------

    public function addRecipient(string $role = 'signer'): void
    {
        if (count($this->recipients) >= (int) config('simplesign.uploads.max_recipients')) {
            $this->dispatch('toast', type: 'warning', text: __('An envelope can have up to :n recipients.', ['n' => config('simplesign.uploads.max_recipients')]));

            return;
        }
        $used = array_column($this->recipients, 'color');
        $color = 0;
        while (in_array($color, $used, true) && $color < 7) {
            $color++;
        }
        $this->recipients[] = ['uuid' => null, 'name' => '', 'email' => '', 'company' => '', 'role' => $role,
            'order' => $this->routing === 'parallel' ? 1 : count(array_filter($this->recipients, fn ($r) => $r['role'] === 'signer')) + 1,
            'auth' => 'link', 'color' => $color, 'tayon' => null, 'template_role' => null];
    }

    /** "I am signing too" shortcut. */
    public function addMe(): void
    {
        $name = $this->senderName ?: auth()->user()?->name;
        $email = $this->senderEmail ?: auth()->user()?->email;
        if (! $email) {
            $this->dispatch('toast', type: 'info', text: __('Enter your name and email in the last step first, or type them here.'));
        }
        foreach ($this->recipients as $i => $r) {
            if (trim($r['name']) === '' && trim($r['email']) === '') {
                $this->recipients[$i]['name'] = (string) $name;
                $this->recipients[$i]['email'] = (string) $email;

                return;
            }
        }
        $this->addRecipient();
        $this->recipients[array_key_last($this->recipients)]['name'] = (string) $name;
        $this->recipients[array_key_last($this->recipients)]['email'] = (string) $email;
    }

    #[On('tayon-contact-picked')]
    public function addTayonContact(array $contact): void
    {
        foreach ($this->recipients as $r) {
            if (mb_strtolower($r['email']) === mb_strtolower((string) ($contact['email'] ?? ''))) {
                $this->dispatch('toast', type: 'info', text: __(':name is already a recipient.', ['name' => $contact['name'] ?? '']));

                return;
            }
        }
        $slot = null;
        foreach ($this->recipients as $i => $r) {
            if (trim($r['name']) === '' && trim($r['email']) === '') {
                $slot = $i;
                break;
            }
        }
        if ($slot === null) {
            $this->addRecipient();
            $slot = array_key_last($this->recipients);
        }
        $this->recipients[$slot]['name'] = mb_substr((string) ($contact['name'] ?? ''), 0, 120);
        $this->recipients[$slot]['email'] = mb_strtolower((string) ($contact['email'] ?? ''));
        $this->recipients[$slot]['company'] = mb_substr((string) ($contact['company'] ?? ''), 0, 120);
        $this->recipients[$slot]['tayon'] = $contact['uid'] ?? null;
        $this->useTayon = true;
    }

    public function removeRecipient(int $i): void
    {
        unset($this->recipients[$i]);
        $this->recipients = array_values($this->recipients);
    }

    public function moveRecipient(int $i, int $dir): void
    {
        $j = $i + $dir;
        if (! isset($this->recipients[$i], $this->recipients[$j])) {
            return;
        }
        [$this->recipients[$i], $this->recipients[$j]] = [$this->recipients[$j], $this->recipients[$i]];
        $this->renumber();
    }

    public function updatedRouting(): void
    {
        $this->renumber();
    }

    protected function renumber(): void
    {
        $n = 0;
        foreach ($this->recipients as $i => $r) {
            if ($r['role'] === 'signer') {
                $n++;
                $this->recipients[$i]['order'] = $this->routing === 'parallel' ? 1 : $n;
            } else {
                $this->recipients[$i]['order'] = 99;
            }
        }
    }

    /** Validate and persist the recipient list. Returns true when everything is fine. */
    public function saveRecipients(bool $goNext = true): bool
    {
        $e = $this->envelope();
        $this->renumber();
        $this->resetErrorBag();
        $seen = [];
        $ok = true;
        foreach ($this->recipients as $i => $r) {
            $name = trim((string) $r['name']);
            $email = mb_strtolower(trim((string) $r['email']));
            $this->recipients[$i]['email'] = $email;
            $this->recipients[$i]['name'] = $name;
            if ($name === '' && $email === '' && count($this->recipients) > 1 && empty($r['template_role'])) {
                continue;
            }
            if ($name === '' || mb_strlen($name) > 120) {
                $this->addError("recipients.$i.name", __('Enter the name.'));
                $ok = false;
            }
            if (isset($seen[$email])) {
                $this->addError("recipients.$i.email", __('This email is already in the list.'));
                $ok = false;

                continue;
            }
            $seen[$email] = true;
            $check = EmailCheck::check($email);
            if (! $check['ok']) {
                $this->addError("recipients.$i.email", $check['message']);
                $this->recipients[$i]['suggestion'] = $check['suggestion'];
                $ok = false;
            }
        }
        if (! array_filter($this->recipients, fn ($r) => $r['role'] === 'signer' && trim($r['email']) !== '')) {
            $this->addError('recipients', __('Add at least one signer.'));
            $ok = false;
        }
        if (! $ok) {
            return false;
        }

        DB::transaction(function () use ($e) {
            $keep = [];
            foreach ($this->recipients as $r) {
                if (trim($r['name']) === '' && trim($r['email']) === '' && empty($r['template_role'])) {
                    continue;
                }
                $row = $r['uuid'] ? $e->recipients()->where('uuid', $r['uuid'])->first() : null;
                $row ??= new Recipient(['envelope_id' => $e->id]);
                $row->fill([
                    'name' => mb_substr($r['name'], 0, 120), 'email' => $r['email'], 'company' => $r['company'] ? mb_substr($r['company'], 0, 120) : null,
                    'role' => $r['role'] === 'cc' ? 'cc' : 'signer', 'routing_order' => (int) $r['order'],
                    'auth' => $r['auth'] === 'email_otp' ? 'email_otp' : 'link', 'color' => (int) $r['color'] % 8,
                    'tayon_contact_uid' => $r['tayon'] ?: null,
                ]);
                $row->envelope_id = $e->id;
                $row->save();
                $keep[] = $row->id;
            }
            $e->recipients()->whereNotIn('id', $keep)->get()->each(function (Recipient $r) {
                $r->fields()->delete();
                $r->delete();
            });
            // cc recipients cannot own fields
            Field::where('envelope_id', $e->id)->whereIn('recipient_id', $e->recipients()->where('role', 'cc')->pluck('id'))->delete();
            $e->forceFill(['routing' => $this->routing === 'sequential' ? 'sequential' : 'parallel', 'last_activity_at' => now()])->save();
        });
        $this->loadRecipients($e->fresh());
        if ($goNext) {
            $this->step = 'fields';
        }

        return true;
    }

    public function useSuggestion(int $i): void
    {
        if (! empty($this->recipients[$i]['suggestion'])) {
            $this->recipients[$i]['email'] = $this->recipients[$i]['suggestion'];
            unset($this->recipients[$i]['suggestion']);
            $this->resetErrorBag("recipients.$i.email");
        }
    }

    public function goTo(string $step): void
    {
        if (! in_array($step, ['documents', 'recipients', 'fields', 'send'], true)) {
            return;
        }
        if (in_array($step, ['fields', 'send'], true) && $this->step === 'recipients' && ! $this->saveRecipients(false)) {
            return;
        }
        $this->step = $step;
    }

    // ---- documents ----------------------------------------------------------------------------

    public function removeDocument(string $docUuid, EnvelopeService $svc): void
    {
        $e = $this->envelope();
        $doc = $e->documents()->where('uuid', $docUuid)->firstOrFail();
        if ($e->documents()->count() <= 1) {
            $this->dispatch('toast', type: 'warning', text: __('Upload another PDF before removing the last one.'));

            return;
        }
        $svc->removeDocument($e, $doc);
    }

    public function moveDocument(string $docUuid, int $dir): void
    {
        $e = $this->envelope();
        $docs = $e->documents()->get()->values();
        $i = $docs->search(fn ($d) => $d->uuid === $docUuid);
        $j = $i + $dir;
        if ($i === false || ! isset($docs[$j])) {
            return;
        }
        [$a, $b] = [$docs[$i], $docs[$j]];
        $pa = $a->position;
        $a->forceFill(['position' => $b->position])->save();
        $b->forceFill(['position' => $pa])->save();
    }

    #[On('documents-changed')]
    public function refreshDocuments(): void {}

    // ---- fields (saved by the editor script) --------------------------------------------------

    /** Replace all fields with the editor's list. Coordinates are fractions of the page (0..1). */
    public function saveFields(array $fields): array
    {
        $e = $this->envelope();
        $docs = $e->documents()->get()->keyBy('uuid');
        $recips = $e->recipients()->where('role', 'signer')->get()->keyBy('uuid');
        $fields = array_slice($fields, 0, (int) config('simplesign.uploads.max_fields'));
        $rows = [];
        foreach ($fields as $f) {
            $doc = $docs[$f['doc'] ?? ''] ?? null;
            $rec = $recips[$f['recipient'] ?? ''] ?? null;
            $type = in_array($f['type'] ?? '', Field::TYPES, true) ? $f['type'] : null;
            $page = (int) ($f['page'] ?? 0);
            if (! $doc || ! $rec || ! $type || $page < 1 || $page > $doc->pages) {
                continue;
            }
            $clamp = fn ($v, $min = 0.0, $max = 1.0) => max($min, min($max, round((float) $v, 6)));
            $w = $clamp($f['w'] ?? 0.2, 0.01, 1);
            $h = $clamp($f['h'] ?? 0.04, 0.008, 1);
            $choices = array_values(array_filter(array_map(fn ($c) => mb_substr(trim((string) $c), 0, 80), (array) ($f['options']['choices'] ?? [])), fn ($c) => $c !== ''));
            $rows[] = [
                'uuid' => Str::isUuid($f['uuid'] ?? '') ? $f['uuid'] : (string) Str::uuid(),
                'envelope_id' => $e->id, 'document_id' => $doc->id, 'recipient_id' => $rec->id, 'type' => $type, 'page' => $page,
                'x' => $clamp($f['x'] ?? 0, 0, 1 - $w), 'y' => $clamp($f['y'] ?? 0, 0, 1 - $h), 'w' => $w, 'h' => $h,
                'required' => $type === 'checkbox' ? (bool) ($f['required'] ?? false) : (bool) ($f['required'] ?? true),
                'label' => isset($f['label']) && trim((string) $f['label']) !== '' ? mb_substr(trim((string) $f['label']), 0, 120) : null,
                'options' => in_array($type, ['dropdown', 'radio'], true) ? json_encode(['choices' => array_slice($choices, 0, 30)]) : null,
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        DB::transaction(function () use ($e, $rows) {
            Field::where('envelope_id', $e->id)->delete();
            foreach (array_chunk($rows, 200) as $chunk) {
                Field::insert($chunk);
            }
        });
        $e->touchActivity();

        return ['saved' => count($rows)];
    }

    // ---- sender identity (guests) -------------------------------------------------------------

    public function requestSenderCode(Notifier $notify): void
    {
        $this->resetErrorBag();
        $this->senderEmail = mb_strtolower(trim($this->senderEmail));
        if (! $this->passesBotCheck('sender_code', 'senderEmail')) {
            return;
        }
        $check = EmailCheck::check($this->senderEmail);
        if (! $check['ok']) {
            $this->addError('senderEmail', $check['message']);

            return;
        }
        if (SenderFlag::isBlocked($this->senderEmail)) {
            $this->addError('senderEmail', __('This email address cannot send documents. Contact support if you think this is a mistake.'));

            return;
        }
        $key = 'sender-code:'.request()->ip();
        $key2 = 'sender-code:'.$this->senderEmail;
        if (RateLimiter::tooManyAttempts($key, 8) || RateLimiter::tooManyAttempts($key2, 4)) {
            $this->addError('senderEmail', __('Too many codes requested. Try again in a few minutes.'));

            return;
        }
        RateLimiter::hit($key, 3600);
        RateLimiter::hit($key2, 900);
        $code = (string) random_int(100000, 999999);
        SenderVerification::create([
            'email' => $this->senderEmail, 'code_hash' => hash('sha256', $code.config('app.key')), 'guest_token' => Visitor::guestToken(),
            'expires_at' => now()->addMinutes((int) config('simplesign.links.otp_ttl_minutes')), 'ip' => request()->ip(),
        ]);
        $notify->senderCode($this->senderEmail, $code);
        $this->codeSent = true;
        $this->senderCode = '';
    }

    public function verifySenderCode(AuditLog $audit): void
    {
        $this->resetErrorBag();
        $email = mb_strtolower(trim($this->senderEmail));
        $v = SenderVerification::where('email', $email)->whereNull('verified_at')->where('expires_at', '>', now())->latest('id')->first();
        if (! $v || $v->attempts >= (int) config('simplesign.links.otp_max_attempts')) {
            $this->addError('senderCode', __('The code expired. Request a new one.'));

            return;
        }
        if (! hash_equals($v->code_hash, hash('sha256', preg_replace('/\D/', '', $this->senderCode).config('app.key')))) {
            $v->increment('attempts');
            $this->addError('senderCode', __('That code is not right. Check the email and try again.'));

            return;
        }
        $v->forceFill(['verified_at' => now()])->save();
        Visitor::rememberVerifiedEmail($email);
        $e = $this->envelope();
        $e->forceFill(['sender_email' => $email, 'sender_verified_at' => now()])->save();
        $audit->record($e, 'sender_verified', ['email' => $email, 'method' => 'email code']);
        $this->codeSent = false;
        $this->dispatch('toast', type: 'success', text: __('Email confirmed.'));
    }

    public function changeSenderEmail(): void
    {
        $e = $this->envelope();
        if (! auth()->check()) {
            $e->forceFill(['sender_verified_at' => null])->save();
            Visitor::forgetVerifiedEmail();
        }
        $this->codeSent = false;
    }

    // ---- send ---------------------------------------------------------------------------------

    protected function saveSettings(Envelope $e): void
    {
        $this->validate([
            'title' => 'required|string|max:190',
            'message' => 'nullable|string|max:5000',
            'senderName' => 'required|string|max:120',
            'expiryDays' => 'required|integer|min:1|max:'.config('simplesign.envelope.max_expiry_days'),
            'reminderFirst' => 'required|integer|min:1|max:30',
            'reminderEvery' => 'required|integer|min:1|max:30',
        ], [], ['senderName' => __('your name'), 'expiryDays' => __('expiry'), 'reminderFirst' => __('first reminder'), 'reminderEvery' => __('reminder interval')]);
        $connection = $this->useTayon && auth()->check() && config('services.tayon.sign_enabled') ? auth()->user()->tayonConnection() : null;
        $e->forceFill([
            'title' => trim($this->title),
            'message' => trim($this->message) ?: null,
            'sender_name' => trim($this->senderName),
            'expires_at' => now()->addDays((int) $this->expiryDays)->endOfDay(),
            'reminder_first_days' => (int) $this->reminderFirst,
            'reminder_every_days' => (int) $this->reminderEvery,
            'reminder_max' => $this->reminders ? (int) config('simplesign.envelope.reminder_max') : 0,
            'tayon_connection_id' => $connection?->id,
            'last_activity_at' => now(),
        ])->save();
    }

    public function saveDraft(): void
    {
        $e = $this->envelope();
        $this->saveSettings($e);
        $this->dispatch('toast', type: 'success', text: __('Draft saved.'));
    }

    public function send(EnvelopeService $svc)
    {
        $e = $this->envelope();
        if (! auth()->check() && ! $this->passesBotCheck('send', 'send')) {
            return null;
        }
        $this->saveSettings($e);
        if (SenderFlag::isBlocked($e->ownerEmail()) || auth()->user()?->isBlocked()) {
            $this->addError('send', __('This account cannot send documents. Contact support if you think this is a mistake.'));

            return null;
        }
        $problems = $svc->sendProblems($e->fresh());
        if ($problems) {
            foreach ($problems as $p) {
                $this->addError('send', $p);
            }

            return null;
        }
        try {
            $e = $svc->send($e->fresh());
        } catch (Throwable $ex) {
            report($ex);
            $this->addError('send', $ex->getMessage());

            return null;
        }
        session()->flash('toast', $e->status === Envelope::HELD ? __('Sent for a quick review before it is emailed.') : __('Sent! We emailed the first signer(s).'));
        if (! auth()->check()) {
            app(Notifier::class)->manageLink((string) $e->sender_email);
        }

        return $this->redirectRoute('envelopes.show', $e);
    }

    public function saveAsTemplate(Templates $templates)
    {
        abort_unless(auth()->check(), 403);
        $e = $this->envelope();
        $this->validate(['templateName' => 'required|string|max:190'], [], ['templateName' => __('template name')]);
        $t = $templates->fromEnvelope($e, trim($this->templateName));
        session()->flash('toast', __('Template “:name” saved.', ['name' => $t->name]));

        return $this->redirectRoute('templates.index');
    }

    public function discard()
    {
        $e = $this->envelope();
        app(\App\Services\Lifecycle::class)->purge($e, 'owner_discarded_draft');
        $e->forceFill(['delete_requested_at' => now()])->save(); // purge() already stored delete_reason 'owner_discarded_draft'
        session()->flash('toast', __('Draft deleted.'));

        return $this->redirectRoute('envelopes.index');
    }

    public function render()
    {
        $e = Envelope::where('uuid', $this->uuid)->with(['documents', 'recipients', 'fields'])->firstOrFail();
        $signers = $e->recipients->where('role', 'signer')->values();
        $docs = $e->documents->map(fn (Document $d) => [
            'uuid' => $d->uuid, 'name' => $d->name, 'pages' => $d->pages, 'sizes' => $d->page_sizes,
            'url' => route('envelopes.document', [$e, $d->uuid]),
        ])->values();
        $fields = $e->fields->map(function (Field $f) use ($e) {
            return [
                'uuid' => $f->uuid, 'type' => $f->type, 'page' => $f->page, 'x' => $f->x, 'y' => $f->y, 'w' => $f->w, 'h' => $f->h,
                'required' => $f->required, 'label' => $f->label, 'options' => $f->options ?: (in_array($f->type, ['dropdown', 'radio'], true) ? ['choices' => []] : null),
                'doc' => $e->documents->firstWhere('id', $f->document_id)?->uuid,
                'recipient' => $e->recipients->firstWhere('id', $f->recipient_id)?->uuid,
            ];
        })->values();

        return view('livewire.envelopes.editor', [
            'envelope' => $e,
            'signers' => $signers,
            'docs' => $docs,
            'fieldsJson' => $fields,
            // the name is saved on send, so do not complain about it while it is typed in
            'problems' => $this->step === 'send' ? array_values(array_filter(app(EnvelopeService::class)->sendProblems($e),
                fn ($p) => ! (trim($this->senderName) !== '' && $p === __('Enter your name.')))) : [],
            'verified' => (bool) $e->sender_verified_at && $e->sender_email,
            'tayonConnected' => auth()->check() && auth()->user()->tayonConnections()->exists(),
        ])->title($e->title);
    }
}
