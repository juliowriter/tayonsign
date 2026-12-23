<?php

namespace App\Services;

use App\Models\Envelope;
use App\Models\Field;
use App\Models\Recipient;
use App\Models\Template;
use Illuminate\Support\Str;

/** Reusable PDFs + roles + fields (accounts only). Template files are separate encrypted copies. */
class Templates
{
    public function __construct(protected Vault $vault, protected EnvelopeService $envelopes, protected AuditLog $audit) {}

    public function fromEnvelope(Envelope $e, string $name): Template
    {
        $e->load(['documents', 'recipients', 'fields']);
        $tplUuid = (string) Str::uuid();
        $roles = [];
        foreach ($e->recipients as $i => $r) {
            $roles[] = ['key' => 'r'.($i + 1), 'name' => $r->template_role ?: ($r->role === 'cc' ? __('Copy recipient :n', ['n' => $i + 1]) : __('Signer :n', ['n' => $i + 1])),
                'role' => $r->role, 'order' => $r->routing_order, 'auth' => $r->auth, 'color' => $r->color, 'recipient_id' => $r->id];
        }
        $docs = [];
        foreach ($e->documents as $i => $d) {
            $rel = 'templates/'.$tplUuid.'/'.$d->uuid.'.pdf';
            $tmp = $this->vault->toTemp($d->path);
            $this->vault->putFile($tmp, $rel);
            @unlink($tmp);
            $docs[] = ['key' => 'd'.($i + 1), 'name' => $d->name, 'path' => $rel, 'sha256' => $d->sha256, 'upload_sha256' => $d->upload_sha256,
                'bytes' => $d->bytes, 'pages' => $d->pages, 'page_sizes' => $d->page_sizes, 'document_id' => $d->id];
        }
        $roleKey = collect($roles)->pluck('key', 'recipient_id');
        $docKey = collect($docs)->pluck('key', 'document_id');
        $fields = $e->fields->map(fn (Field $f) => [
            'role' => $roleKey[$f->recipient_id] ?? null, 'doc' => $docKey[$f->document_id] ?? null, 'type' => $f->type, 'page' => $f->page,
            'x' => $f->x, 'y' => $f->y, 'w' => $f->w, 'h' => $f->h, 'required' => $f->required, 'label' => $f->label, 'options' => $f->options,
        ])->filter(fn ($f) => $f['role'] && $f['doc'])->values()->all();

        return Template::create([
            'uuid' => $tplUuid, 'user_id' => auth()->id(), 'name' => mb_substr($name, 0, 190), 'message' => $e->message, 'routing' => $e->routing ?: 'parallel',
            'roles' => array_map(fn ($r) => array_diff_key($r, ['recipient_id' => 1]), $roles),
            'documents' => array_map(fn ($d) => array_diff_key($d, ['document_id' => 1]), $docs),
            'fields' => $fields,
        ]);
    }

    /** New draft envelope from a template; recipients start with the role names and empty emails. */
    public function use(Template $t): Envelope
    {
        $e = $this->envelopes->createDraft($t->name);
        $e->forceFill(['message' => $t->message, 'routing' => $t->routing, 'template_id' => $t->id])->save();
        $docIds = [];
        foreach ($t->documents as $i => $d) {
            $uuid = (string) Str::uuid();
            $rel = $e->uuid.'/docs/'.$uuid.'.pdf';
            $tmp = $this->vault->toTemp($d['path']);
            $this->vault->putFile($tmp, $rel);
            @unlink($tmp);
            $doc = $e->documents()->create(['uuid' => $uuid, 'position' => $i + 1, 'name' => $d['name'], 'source' => 'template',
                'upload_sha256' => $d['upload_sha256'] ?? $d['sha256'], 'sha256' => $d['sha256'], 'path' => $rel, 'bytes' => $d['bytes'],
                'pages' => $d['pages'], 'page_sizes' => $d['page_sizes']]);
            $docIds[$d['key']] = $doc->id;
            $this->audit->record($e, 'document_added', ['name' => $d['name'], 'pages' => $d['pages'], 'sha256' => $d['sha256'], 'source' => 'template']);
        }
        $recIds = [];
        foreach ($t->roles as $r) {
            $rec = Recipient::create(['envelope_id' => $e->id, 'role' => $r['role'], 'name' => '', 'email' => '', 'routing_order' => $r['order'],
                'auth' => $r['auth'], 'color' => $r['color'] ?? 0, 'template_role' => $r['name']]);
            $recIds[$r['key']] = $rec->id;
        }
        foreach ($t->fields as $f) {
            if (! isset($docIds[$f['doc']], $recIds[$f['role']])) {
                continue;
            }
            Field::create(['envelope_id' => $e->id, 'document_id' => $docIds[$f['doc']], 'recipient_id' => $recIds[$f['role']], 'type' => $f['type'],
                'page' => $f['page'], 'x' => $f['x'], 'y' => $f['y'], 'w' => $f['w'], 'h' => $f['h'], 'required' => $f['required'],
                'label' => $f['label'], 'options' => $f['options']]);
        }
        $t->increment('uses');

        return $e;
    }

    public function delete(Template $t): void
    {
        $this->vault->deleteDir('templates/'.$t->uuid);
        $t->delete();
    }
}
