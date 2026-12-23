<?php

namespace App\Livewire;

use App\Models\Envelope;
use App\Models\TayonConnection;
use App\Services\EnvelopeService;
use App\Services\PdfRejected;
use App\Services\Tayon\TayonException;
use App\Services\Tayon\TayonSign;
use App\Services\Vault;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** Modal: connect a Tayon key, pick CRM contacts as signers, or import a contact's PDF. Accounts only. */
class TayonPanel extends Component
{
    public bool $open = false;

    public string $mode = 'contacts'; // contacts | files

    #[Locked]
    public ?string $envelopeUuid = null;

    public string $token = '';

    public string $search = '';

    public array $contacts = [];

    public ?string $cursor = null;

    public ?array $fileContact = null;

    public array $files = [];

    public ?string $error = null;

    #[On('tayon-open')]
    public function openPanel(string $mode = 'contacts', ?string $envelope = null): void
    {
        $this->mode = in_array($mode, ['contacts', 'files'], true) ? $mode : 'contacts';
        $this->envelopeUuid = $envelope;
        $this->open = true;
        $this->error = null;
        $this->fileContact = null;
        $this->files = [];
        if ($this->connection()) {
            $this->runSearch();
        }
    }

    protected function connection(): ?TayonConnection
    {
        return auth()->user()?->tayonConnection();
    }

    public function connect(TayonSign $tayon): void
    {
        abort_unless(auth()->check(), 403);
        $this->error = null;
        $token = trim($this->token);
        if (strlen($token) < 10 || strlen($token) > 200) {
            $this->error = __('Paste your Tayon Integration Key.');

            return;
        }
        try {
            $me = $tayon->me($token);
        } catch (TayonException $e) {
            $this->error = $e->getMessage();

            return;
        }
        // a pasted key replaces the previous pasted key; the automatic one from the Tayon launch stays
        auth()->user()->tayonConnections()->where('source', 'manual')->delete();
        auth()->user()->tayonConnections()->create(['source' => 'manual', 'token' => $token, 'label' => 'Tayon', 'account_name' => $me['account']['name'] ?? null, 'last_used_at' => now()]);
        $this->token = '';
        $this->dispatch('toast', type: 'success', text: __('Tayon connected: :name', ['name' => $me['account']['name'] ?? 'Tayon']));
        $this->runSearch();
    }

    public function updatedSearch(): void
    {
        $this->runSearch();
    }

    public function runSearch(bool $more = false): void
    {
        $c = $this->connection();
        if (! $c) {
            return;
        }
        try {
            $res = app(TayonSign::class)->searchContacts($c->token, trim($this->search), $more ? $this->cursor : null, 20);
            $this->contacts = $more ? array_merge($this->contacts, $res['contacts']) : $res['contacts'];
            $this->cursor = $res['next_cursor'];
            $this->error = null;
            $c->forceFill(['last_used_at' => now()])->save();
        } catch (TayonException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function pick(int $i): void
    {
        $contact = $this->contacts[$i] ?? null;
        if (! $contact) {
            return;
        }
        if ($this->mode === 'files') {
            $this->fileContact = $contact;
            try {
                $this->files = app(TayonSign::class)->contactFiles($this->connection()->token, $contact['uid']);
                $this->error = $this->files ? null : __('This contact has no PDF files.');
            } catch (TayonException $e) {
                $this->error = $e->getMessage();
            }

            return;
        }
        if (empty($contact['email'])) {
            $this->error = __('This contact has no email address.');

            return;
        }
        $this->dispatch('tayon-contact-picked', contact: $contact);
        $this->dispatch('toast', type: 'success', text: __(':name added', ['name' => $contact['name'] ?? '']));
    }

    public function importFile(string $fileUid, TayonSign $tayon, Vault $vault, EnvelopeService $svc): void
    {
        $e = Envelope::where('uuid', (string) $this->envelopeUuid)->first();
        abort_unless($e && $e->isOwnedByVisitor() && $e->isDraft(), 404);
        $tmp = $vault->tempPath('.pdf');
        try {
            $item = $tayon->downloadFile($this->connection()->token, $fileUid, $tmp, (int) config('simplesign.uploads.max_mb') * 1048576);
            $svc->addDocument($e, $tmp, (string) ($item['name'] ?? 'tayon.pdf'), 'tayon');
            $this->open = false;
            $this->dispatch('toast', type: 'success', text: __('Imported from Tayon.'));
            $this->dispatch('documents-changed');
        } catch (TayonException|PdfRejected $ex) {
            $this->error = $ex->getMessage();
        } finally {
            @unlink($tmp);
        }
    }

    public function disconnect(): void
    {
        auth()->user()?->tayonConnections()->delete();
        $this->contacts = [];
    }

    public function render()
    {
        return view('livewire.tayon-panel', ['connection' => $this->connection(), 'demo' => (bool) config('services.tayon.sign_fake')]);
    }
}
