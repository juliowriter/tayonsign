<?php

namespace Tests\Feature;

use App\Livewire\Envelopes\Show;
use App\Models\Envelope;
use App\Models\Field;
use App\Models\Recipient;
use App\Services\EnvelopeService;
use App\Support\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class SenderSignsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sender_who_is_a_signer_can_sign_from_the_dashboard_when_it_is_their_turn(): void
    {
        config(['simplesign.vault.root' => sys_get_temp_dir().'/ss-self-'.Str::random(5)]);
        Http::fake();
        Visitor::setGuestToken($g = (string) Str::uuid());
        $svc = app(EnvelopeService::class);
        $e = $svc->createDraft('Self sign');
        $doc = $svc->addDocument($e, EnvelopeFlowTest::pdf(1), 's.pdf');
        $e->forceFill(['sender_name' => 'Sam', 'sender_email' => 'sam@example.com', 'sender_verified_at' => now(), 'routing' => 'sequential'])->save();
        $alice = Recipient::create(['envelope_id' => $e->id, 'name' => 'Alice', 'email' => 'alice@example.com', 'routing_order' => 1]);
        $sam = Recipient::create(['envelope_id' => $e->id, 'name' => 'Sam', 'email' => 'SAM@example.com', 'routing_order' => 2, 'color' => 1]);
        foreach ([$alice, $sam] as $r) {
            Field::create(['envelope_id' => $e->id, 'document_id' => $doc->id, 'recipient_id' => $r->id, 'type' => 'signature', 'page' => 1, 'x' => .1, 'y' => .8, 'w' => .3, 'h' => .05]);
        }
        $svc->send($e->fresh());

        $show = fn () => Livewire::withCookies([Visitor::COOKIE => $g])->test(Show::class, ['envelope' => $e->fresh()]);
        $show()->assertSee(__('You are signer :n of :t. You can sign after :names signed; we will email you, and a Sign now button will appear here.', ['n' => 2, 't' => 2, 'names' => 'Alice']))
            ->assertDontSee(__('Your signature is needed'));
        $show()->call('signNow')->assertNoRedirect();

        // Alice signs → it is Sam's turn
        $alice->refresh();
        $svc->recordView($alice);
        $svc->consent($alice, \App\Models\Disclosure::current('en'));
        $svc->adopt($alice, 'signature', 'drawn', 'data:image/png;base64,'.base64_encode((function () { $i = imagecreatetruecolor(100, 40); ob_start(); imagepng($i); return ob_get_clean(); })()));
        $svc->finishSigning($alice->fresh(), [$alice->fields()->first()->uuid => 'adopted']);
        $this->assertSame('sent', $sam->fresh()->status);
        $emailed = $sam->fresh()->token_hash;

        $show()->assertSee(__('Your signature is needed'))->call('signNow')->assertRedirectContains('/s/');
        $this->assertNotSame($emailed, $sam->fresh()->token_hash, 'the emailed link is replaced');
        $this->assertTrue($e->events()->where('event', 'link_reissued')->exists());
    }
}
