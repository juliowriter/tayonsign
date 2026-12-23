<?php

namespace Tests\Feature;

use App\Livewire\Envelopes\Editor;
use App\Models\Envelope;
use App\Services\EnvelopeService;
use App\Support\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class HumanCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_turnstile_runs_once_per_session_and_the_widget_then_disappears(): void
    {
        config(['simplesign.turnstile.site_key' => 'site', 'simplesign.turnstile.secret' => 'secret', 'simplesign.vault.root' => sys_get_temp_dir().'/ss-hc-'.Str::random(5)]);
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => true]),
            'send.rexset.com/*' => Http::response(['success' => true]),
        ]);
        Visitor::setGuestToken($g = (string) Str::uuid());
        $svc = app(EnvelopeService::class);
        $e = $svc->createDraft('Human');
        $svc->addDocument($e, EnvelopeFlowTest::pdf(1), 'h.pdf');

        $lw = Livewire::withCookies([Visitor::COOKIE => $g])->test(Editor::class, ['envelope' => $e])->set('step', 'send')
            ->assertSeeHtml('ss-turnstile');
        // no token: refused
        $lw->set('senderEmail', 'sam@example.com')->call('requestSenderCode')->assertHasErrors('senderEmail');
        Http::assertSentCount(0);
        // with a token: verified once with Cloudflare
        $lw->set('turnstileToken', 'tok')->call('requestSenderCode')->assertHasNoErrors()->assertDontSeeHtml('ss-turnstile');
        $cloudflare = fn () => collect(Http::recorded())->filter(fn ($r) => str_contains($r[0]->url(), 'cloudflare'))->count();
        $this->assertSame(1, $cloudflare());
        // later protected actions in the same session do not ask again
        $lw->set('codeSent', false)->call('requestSenderCode')->assertHasNoErrors();
        $this->assertSame(1, $cloudflare());
    }
}
