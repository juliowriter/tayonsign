<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\Envelope;
use App\Models\User;
use App\Services\EnvelopeService;
use App\Support\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['simplesign.vault.root' => sys_get_temp_dir().'/ss-admin-'.Str::random(6)]);
        Http::fake();
        Visitor::setGuestToken((string) Str::uuid());
    }

    protected function envelope(): Envelope
    {
        $svc = app(EnvelopeService::class);
        $e = $svc->createDraft('Admin test');
        $svc->addDocument($e, EnvelopeFlowTest::pdf(1), 'a.pdf');

        return $e;
    }

    public function test_admin_pages_render_for_admins_only(): void
    {
        $e = $this->envelope();
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        $pages = ['/admin', '/admin/users', '/admin/users/'.$user->id, '/admin/envelopes', '/admin/envelopes/'.$e->uuid, '/admin/abuse', '/admin/emails', '/admin/health', '/admin/promos'];
        foreach ($pages as $p) {
            $this->actingAs($user)->get($p)->assertNotFound();
            $this->actingAs($admin)->get($p)->assertOk();
        }
        $this->actingAs($admin)->get('/admin')->assertSee('Median time to complete');
    }

    public function test_break_glass_requires_a_reason_and_is_logged(): void
    {
        $e = $this->envelope();
        $doc = $e->documents()->first();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get("/admin/envelopes/{$e->uuid}/file/{$doc->uuid}")->assertStatus(422);
        $this->actingAs($admin)->get("/admin/envelopes/{$e->uuid}/file/{$doc->uuid}?reason=".urlencode('Abuse report #12 investigation'))->assertStatus(422); // a reason in the URL is not accepted
        \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Admin\EnvelopeShow::class, ['envelope' => $e])
            ->set('reason', 'short')->call('openFile', $doc->uuid)->assertHasErrors('reason');
        $url = \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Admin\EnvelopeShow::class, ['envelope' => $e])
            ->set('reason', 'Abuse report #12 investigation')->call('openFile', $doc->uuid)->effects['redirect'];
        $this->assertStringNotContainsString('Abuse', $url);
        $this->actingAs($admin)->get($url)->assertOk();
        $this->actingAs($admin)->get($url)->assertStatus(422); // one-time grant
        $this->assertTrue(AdminAction::where('action', 'envelope.file_access')->exists());
        $this->assertTrue($e->events()->where('event', 'admin_access')->exists());
    }

    public function test_clearing_a_block_unblocks_the_account_and_retries_are_logged(): void
    {
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        $e = $this->envelope();
        $e->forceFill(['user_id' => $owner->id, 'guest_token' => null])->save();
        $admin = User::factory()->create(['is_admin' => true]);
        $lw = \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Admin\EnvelopeShow::class, ['envelope' => $e]);
        $lw->call('flagSender', 'blocked');
        $this->assertSame('blocked', $owner->fresh()->status);
        $lw->call('flagSender', 'none');
        $this->assertSame('active', $owner->fresh()->status);

        $log = \App\Models\EmailLog::create(['type' => 'invite', 'to_email' => 'x@example.com', 'subject' => 's', 'html' => '<p>x</p>', 'status' => 'failed']);
        \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Admin\Emails::class)->call('retry', $log->id);
        $this->assertTrue(AdminAction::where('action', 'email.retry')->where('target_id', $log->id)->exists());
    }
}
