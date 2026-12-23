<?php

namespace Tests\Feature;

use App\Livewire\Envelopes\Editor;
use App\Livewire\TayonPanel;
use App\Livewire\Templates\Index as TemplatesIndex;
use App\Models\Envelope;
use App\Models\Field;
use App\Models\Recipient;
use App\Models\Template;
use App\Models\User;
use App\Services\EnvelopeService;
use App\Services\Templates;
use App\Support\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class TemplatesAndTayonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['simplesign.vault.root' => sys_get_temp_dir().'/ss-tpl-'.Str::random(6)]);
        Http::fake();
        Visitor::setGuestToken((string) Str::uuid());
    }

    public function test_save_and_use_a_template(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $svc = app(EnvelopeService::class);
        $e = $svc->createDraft('Lease');
        $doc = $svc->addDocument($e, EnvelopeFlowTest::pdf(2), 'Lease.pdf');
        $r1 = Recipient::create(['envelope_id' => $e->id, 'name' => 'Tenant Person', 'email' => 't@example.com', 'routing_order' => 1]);
        $r2 = Recipient::create(['envelope_id' => $e->id, 'name' => 'Landlord Person', 'email' => 'l@example.com', 'routing_order' => 2, 'color' => 1]);
        foreach ([$r1, $r2] as $r) {
            Field::create(['envelope_id' => $e->id, 'document_id' => $doc->id, 'recipient_id' => $r->id, 'type' => 'signature', 'page' => 2, 'x' => .1, 'y' => .7, 'w' => .3, 'h' => .05]);
        }
        $t = app(Templates::class)->fromEnvelope($e, 'Standard lease');
        $this->assertCount(2, $t->roles);
        $this->assertCount(2, $t->fields);
        $this->assertStringNotContainsString('t@example.com', json_encode($t->toArray()), 'no personal data in templates');

        Livewire::test(TemplatesIndex::class)->assertSee('Standard lease')->call('useTemplate', $t->uuid)->assertRedirect();
        $new = Envelope::latest('id')->first();
        $this->assertNotSame($e->id, $new->id);
        $this->assertSame(1, $new->documents()->count());
        $this->assertSame(2, $new->fields()->count());
        $this->assertSame(['Signer 1', 'Signer 2'], $new->recipients()->pluck('template_role')->all());
        $this->assertSame(1, $t->fresh()->uses);

        // the placeholders must be filled in before moving on, and their fields survive
        Livewire::test(Editor::class, ['envelope' => $new])->call('saveRecipients')->assertHasErrors(['recipients.0.name']);
        $this->assertSame(2, $new->fields()->count());

        // another user cannot use it
        $this->actingAs(User::factory()->create());
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::test(TemplatesIndex::class)->call('useTemplate', $t->uuid);
    }

    public function test_tayon_panel_connects_picks_contacts_and_imports_a_pdf(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $svc = app(EnvelopeService::class);
        $e = $svc->createDraft('From CRM');
        $svc->addDocument($e, EnvelopeFlowTest::pdf(1), 'first.pdf');

        $panel = Livewire::test(TayonPanel::class)->call('openPanel', 'contacts', $e->uuid)
            ->set('token', 'invalid-key-123')->call('connect')->assertSet('error', __('Tayon did not accept this key. Check that it is an active Integration Key.')) // gitleaks:allow (fake key)
            ->set('token', 'demo-integration-key')->call('connect')->assertSet('error', null);
        $this->assertSame('demo-integration-key', $user->tayonConnections()->first()->token);
        $this->assertNotSame('demo-integration-key', \DB::table('tayon_connections')->value('token'), 'stored encrypted');

        $panel->set('search', 'Olivia')->call('pick', 0)->assertDispatched('tayon-contact-picked');

        Livewire::test(TayonPanel::class)->call('openPanel', 'files', $e->uuid)->call('pick', 0)->assertSet('files', fn ($f) => count($f) === 1)
            ->call('importFile', 'file-demo0000000000000000');
        $this->assertSame(2, $e->documents()->count());
        $this->assertSame('tayon', $e->documents()->reorder()->latest('id')->first()->source);

        // the editor receives the contact
        Livewire::test(Editor::class, ['envelope' => $e])
            ->dispatch('tayon-contact-picked', contact: ['uid' => 'demo0000000000000000', 'name' => 'Olivia Smith', 'email' => 'olivia.smith@example.com', 'company' => 'Sunrise Realty'])
            ->assertSet('recipients.0.email', 'olivia.smith@example.com')->assertSet('recipients.0.tayon', 'demo0000000000000000');
    }
}
