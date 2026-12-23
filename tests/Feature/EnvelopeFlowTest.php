<?php

namespace Tests\Feature;

use App\Livewire\Envelopes\Editor;
use App\Livewire\Envelopes\Show;
use App\Livewire\Sign\Session;
use App\Models\AuditEvent;
use App\Models\EmailLog;
use App\Models\Envelope;
use App\Models\Recipient;
use App\Models\RetentionNotice;
use App\Services\AuditLog;
use App\Services\Lifecycle;
use App\Services\Vault;
use App\Support\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class EnvelopeFlowTest extends TestCase
{
    use RefreshDatabase;

    protected string $vaultRoot;

    protected string $guest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->vaultRoot = sys_get_temp_dir().'/ss-vault-'.Str::random(8);
        config(['simplesign.vault.root' => $this->vaultRoot]);
        Http::fake(['send.rexset.com/*' => Http::response(['success' => true], 200)]);
        $this->guest = (string) Str::uuid();
        Visitor::setGuestToken($this->guest);
    }

    protected function tearDown(): void
    {
        Visitor::reset();
        if (is_dir($this->vaultRoot)) {
            exec('rm -rf '.escapeshellarg($this->vaultRoot));
        }
        parent::tearDown();
    }

    public static function pdf(int $pages = 2): string
    {
        $path = sys_get_temp_dir().'/ss-test-'.Str::random(6).'.pdf';
        $p = new \TCPDF('P', 'pt', 'LETTER');
        $p->setPrintHeader(false);
        $p->setPrintFooter(false);
        for ($i = 1; $i <= $pages; $i++) {
            $p->AddPage();
            $p->SetFont('helvetica', '', 14);
            $p->Write(0, "Service agreement, page $i");
        }
        $p->Output($path, 'F');

        return $path;
    }

    protected function signaturePng(): string
    {
        $img = imagecreatetruecolor(300, 90);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imageline($img, 10, 60, 290, 30, imagecolorallocate($img, 20, 40, 120));
        ob_start();
        imagepng($img);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    protected function lastEmailTo(string $email): EmailLog
    {
        return EmailLog::where('to_email', $email)->latest('id')->firstOrFail();
    }

    /** The body actually sent to Rexset for a logged email (the log keeps only a redacted copy once delivered). */
    protected function delivered(EmailLog $log): string
    {
        $hit = collect(\Illuminate\Support\Facades\Http::recorded())->map(fn ($pair) => $pair[0]->data())
            ->filter(fn ($d) => ($d['to'] ?? null) === $log->to_email && ($d['subject'] ?? null) === $log->subject)->last();
        $this->assertNotNull($hit, 'email was delivered to Rexset');

        return (string) $hit['body'];
    }

    /** Upload → recipients → fields → guest email code → send. Returns the envelope. */
    protected function sendEnvelope(string $routing = 'sequential', ?string $message = null, int $signers = 2): Envelope
    {
        $res = $this->withUnencryptedCookie(Visitor::COOKIE, $this->guest)
            ->post('/envelopes', ['file' => new UploadedFile(self::pdf(), 'Service agreement.pdf', 'application/pdf', null, true)], ['Accept' => 'application/json'])
            ->assertOk()->assertJson(['ok' => true]);
        $e = Envelope::latest('id')->firstOrFail();
        $this->assertSame($e->guest_token, $this->guest);
        $this->assertCount(1, $e->documents);
        $this->assertSame(2, $e->documents[0]->pages);

        $people = [['name' => 'Alice Buyer', 'email' => 'alice@example.com'], ['name' => 'Bob Seller', 'email' => 'bob@example.com'], ['name' => 'Carol Agent', 'email' => 'carol@example.com']];
        $lw = Livewire::test(Editor::class, ['envelope' => $e]);
        $recips = [];
        foreach (array_slice($people, 0, $signers) as $i => $p) {
            $recips[] = ['uuid' => null, 'name' => $p['name'], 'email' => $p['email'], 'company' => '', 'role' => 'signer', 'order' => $i + 1, 'auth' => 'link', 'color' => $i, 'tayon' => null, 'template_role' => null];
        }
        $recips[] = ['uuid' => null, 'name' => 'Dan Copy', 'email' => 'dan@example.com', 'company' => '', 'role' => 'cc', 'order' => 99, 'auth' => 'link', 'color' => 5, 'tayon' => null, 'template_role' => null];
        $lw->set('routing', $routing)->set('recipients', $recips)->call('saveRecipients')->assertHasNoErrors()->assertSet('step', 'fields');

        $e->refresh()->load(['recipients', 'documents']);
        $doc = $e->documents[0]->uuid;
        $fields = [];
        foreach ($e->recipients->where('role', 'signer') as $r) {
            $fields[] = ['uuid' => (string) Str::uuid(), 'type' => 'signature', 'doc' => $doc, 'page' => 2, 'recipient' => $r->uuid, 'x' => 0.1, 'y' => 0.7, 'w' => 0.3, 'h' => 0.06, 'required' => true];
            $fields[] = ['uuid' => (string) Str::uuid(), 'type' => 'date', 'doc' => $doc, 'page' => 2, 'recipient' => $r->uuid, 'x' => 0.5, 'y' => 0.72, 'w' => 0.15, 'h' => 0.03, 'required' => true];
            $fields[] = ['uuid' => (string) Str::uuid(), 'type' => 'text', 'doc' => $doc, 'page' => 1, 'recipient' => $r->uuid, 'x' => 0.1, 'y' => 0.3, 'w' => 0.3, 'h' => 0.03, 'required' => true, 'label' => 'Phone'];
            $fields[] = ['uuid' => (string) Str::uuid(), 'type' => 'checkbox', 'doc' => $doc, 'page' => 1, 'recipient' => $r->uuid, 'x' => 0.1, 'y' => 0.4, 'w' => 0.02, 'h' => 0.015, 'required' => false];
        }
        $lw->call('saveFields', $fields);
        $this->assertSame(count($fields), $e->fields()->count());

        $lw->call('goTo', 'send')->set('senderName', 'Sam Sender')->set('senderEmail', 'sam@example.com')
            ->set('message', $message ?? 'Please sign, thanks!')->call('requestSenderCode')->assertHasNoErrors()->assertSet('codeSent', true);
        preg_match('/(\d{6})/', strip_tags($this->delivered($this->lastEmailTo('sam@example.com'))), $m);
        $lw->set('senderCode', $m[1])->call('verifySenderCode')->assertHasNoErrors();
        $this->assertNotNull($e->fresh()->sender_verified_at);
        $lw->call('send')->assertHasNoErrors()->assertRedirect(route('envelopes.show', $e));

        return $e->fresh(['recipients', 'documents', 'fields']);
    }

    protected function tokenFromInvite(string $email): string
    {
        $log = EmailLog::where('to_email', $email)->whereIn('type', ['invite', 'reminder'])->latest('id')->firstOrFail();
        preg_match('#/s/([A-Za-z0-9]{48})#', $this->delivered($log), $m);

        return $m[1];
    }

    protected function sign(string $email, ?string $phone = '407-555-0100'): void
    {
        $token = $this->tokenFromInvite($email);
        $r = Recipient::findByToken($token);
        $lw = Livewire::test(Session::class, ['token' => $token])->assertSee($r->envelope->title);
        $lw->call('consent')->assertHasErrors('agree');
        $lw->set('agree', true)->call('consent')->assertHasNoErrors();
        $this->assertNotNull($r->fresh()->consented_at);
        $lw->call('adopt', 'signature', 'drawn', $this->signaturePng())->assertReturned(['ok' => true]);
        $values = [];
        foreach ($r->fields as $f) {
            $values[$f->uuid] = match ($f->type) { 'signature' => 'adopted', 'text' => $phone, 'checkbox' => '1', default => '' };
        }
        $lw->call('finish', $values)->assertReturned(['errors' => []]);
        $this->assertSame('signed', $r->fresh()->status);
    }

    public function test_full_sequential_flow_completes_and_verifies(): void
    {
        $e = $this->sendEnvelope('sequential');
        $this->assertSame(Envelope::SENT, $e->status);
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{10}$/', $e->verification_id);

        // only the first signer is invited; the cc recipient is notified
        $this->assertTrue(EmailLog::where('to_email', 'alice@example.com')->where('type', 'invite')->exists());
        $this->assertFalse(EmailLog::where('to_email', 'bob@example.com')->where('type', 'invite')->exists());
        $this->assertTrue(EmailLog::where('to_email', 'dan@example.com')->where('type', 'cc_notice')->exists());
        $this->assertTrue(EmailLog::where('to_email', 'sam@example.com')->where('type', 'manage_link')->exists());

        $this->sign('alice@example.com');
        $this->assertTrue(EmailLog::where('to_email', 'bob@example.com')->where('type', 'invite')->exists(), 'second signer invited after the first signs');
        $this->assertSame(Envelope::SENT, $e->fresh()->status);

        $this->sign('bob@example.com');
        $e->refresh();
        $this->assertSame(Envelope::COMPLETED, $e->status);
        $vault = app(Vault::class);
        $this->assertSame($e->final_sha256, $vault->sha256($e->final_path));
        $this->assertSame($e->certificate_sha256, $vault->sha256($e->certificate_path));
        $this->assertStringStartsWith('%PDF', substr($vault->get($e->final_path), 0, 4));
        // 2 pages + certificate page(s)
        $this->assertGreaterThan(2, (int) preg_match_all('#/Type\s*/Page[^s]#', $vault->get($e->final_path)));

        // everyone got the completed email with a signed download link that works
        foreach (['alice@example.com', 'bob@example.com', 'dan@example.com', 'sam@example.com'] as $to) {
            $this->assertTrue(EmailLog::where('to_email', $to)->where('type', 'completed')->exists(), "completed email to $to");
        }
        preg_match('#href="([^"]+/d/[^"]+/final[^"]+)"#', html_entity_decode($this->delivered($this->lastEmailTo('dan@example.com'))), $m);
        $this->get($m[1])->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // audit chain
        $chain = app(AuditLog::class)->verify($e);
        $this->assertTrue($chain['ok']);
        $events = $e->events()->pluck('event')->all();
        foreach (['envelope_created', 'document_added', 'sender_verified', 'envelope_sent', 'invitation_sent', 'document_viewed', 'consent_given', 'signature_adopted', 'signed', 'completed'] as $ev) {
            $this->assertContains($ev, $events);
        }

        // public verification page
        $this->get('/verify/'.$e->verification_id)->assertOk()->assertSee('Issued by TayonSign and completed')->assertSee($e->final_sha256)
            ->assertSee('al••')->assertDontSee('alice@example.com');
        $this->get('/verify/ZZZZZZZZZZ')->assertNotFound();

        // owner can download, a stranger cannot
        $this->withUnencryptedCookie(Visitor::COOKIE, $this->guest)->get(route('envelopes.download', [$e, 'final']))->assertOk();
        $stranger = (string) Str::uuid();
        $this->withUnencryptedCookie(Visitor::COOKIE, $stranger)->get(route('envelopes.download', [$e, 'final']))->assertNotFound();
        $this->withUnencryptedCookie(Visitor::COOKIE, $stranger)->get(route('envelopes.show', $e))->assertNotFound();
    }

    public function test_parallel_invites_everyone_at_once(): void
    {
        $this->sendEnvelope('parallel', signers: 3);
        foreach (['alice@example.com', 'bob@example.com', 'carol@example.com'] as $to) {
            $this->assertTrue(EmailLog::where('to_email', $to)->where('type', 'invite')->exists());
        }
    }

    public function test_required_fields_and_consent_are_enforced(): void
    {
        $this->sendEnvelope();
        $token = $this->tokenFromInvite('alice@example.com');
        $lw = Livewire::test(Session::class, ['token' => $token]);
        // no consent yet: cannot adopt
        $lw->call('adopt', 'signature', 'drawn', $this->signaturePng())->assertReturned(['ok' => false, 'error' => __('This document can no longer be signed.')]);
        $lw->set('agree', true)->call('consent');
        $res = $lw->call('finish', [])->effects['returns'][0];
        $this->assertNotEmpty($res['errors']);
        $this->assertSame('viewed', Recipient::findByToken($token)->status);
    }

    public function test_decline_closes_the_envelope(): void
    {
        $e = $this->sendEnvelope();
        $token = $this->tokenFromInvite('alice@example.com');
        Livewire::test(Session::class, ['token' => $token])->set('declineReason', 'Wrong price')->call('decline');
        $this->assertSame(Envelope::DECLINED, $e->fresh()->status);
        $this->assertTrue(EmailLog::where('to_email', 'sam@example.com')->where('type', 'declined')->exists());
        Livewire::test(Session::class, ['token' => $token])->assertSee(__('This request was declined'));
    }

    public function test_void_invalidates_links(): void
    {
        $e = $this->sendEnvelope();
        $token = $this->tokenFromInvite('alice@example.com');
        Livewire::withCookies([Visitor::COOKIE => $this->guest])->test(Show::class, ['envelope' => $e])->set('voidReason', 'Sent by mistake')->call('void');
        $this->assertSame(Envelope::VOIDED, $e->fresh()->status);
        $this->assertNull(Recipient::findByToken($token));
        $this->assertTrue(EmailLog::where('to_email', 'alice@example.com')->where('type', 'voided')->exists());
    }

    public function test_reminder_replaces_the_link(): void
    {
        $e = $this->sendEnvelope();
        $old = $this->tokenFromInvite('alice@example.com');
        $r = Recipient::findByToken($old);
        $r->forceFill(['sent_at' => now()->subDays(3)])->save();
        $this->assertSame(1, app(Lifecycle::class)->sendReminders());
        $this->assertNull(Recipient::findByToken($old));
        $this->assertNotNull(Recipient::findByToken($this->tokenFromInvite('alice@example.com')));
        $this->assertSame(1, $r->fresh()->reminders_sent);
    }

    public function test_phishing_like_message_is_held_for_review(): void
    {
        $e = $this->sendEnvelope('sequential', 'Urgent: verify your account at https://bit.ly/x1');
        $this->assertSame(Envelope::HELD, $e->status);
        $this->assertFalse(EmailLog::where('to_email', 'alice@example.com')->where('type', 'invite')->exists());
        $this->assertTrue(EmailLog::where('to_email', 'sam@example.com')->where('type', 'held')->exists());
    }

    public function test_disposable_and_typo_addresses_are_rejected(): void
    {
        $this->withUnencryptedCookie(Visitor::COOKIE, $this->guest)
            ->post('/envelopes', ['file' => new UploadedFile(self::pdf(1), 'a.pdf', 'application/pdf', null, true)], ['Accept' => 'application/json'])->assertOk();
        $e = Envelope::latest('id')->first();
        Livewire::test(Editor::class, ['envelope' => $e])
            ->set('recipients', [
                ['uuid' => null, 'name' => 'Temp', 'email' => 'x@mailinator.com', 'company' => '', 'role' => 'signer', 'order' => 1, 'auth' => 'link', 'color' => 0, 'tayon' => null, 'template_role' => null],
                ['uuid' => null, 'name' => 'Typo', 'email' => 'joe@gamil.com', 'company' => '', 'role' => 'signer', 'order' => 2, 'auth' => 'link', 'color' => 1, 'tayon' => null, 'template_role' => null],
            ])
            ->call('saveRecipients')
            ->assertHasErrors(['recipients.0.email', 'recipients.1.email'])
            ->assertSet('recipients.1.suggestion', 'joe@gmail.com');
        $this->assertSame(0, $e->recipients()->count());
    }

    public function test_non_pdf_upload_is_rejected(): void
    {
        $txt = sys_get_temp_dir().'/ss-'.Str::random(5).'.pdf';
        file_put_contents($txt, 'not a pdf at all');
        $this->post('/envelopes', ['file' => new UploadedFile($txt, 'fake.pdf', 'application/pdf', null, true)], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJson(['ok' => false]);
        $this->assertSame(0, Envelope::count());
    }

    public function test_audit_events_are_append_only(): void
    {
        $e = $this->sendEnvelope();
        $ev = AuditEvent::where('envelope_id', $e->id)->first();
        try {
            $ev->update(['event' => 'tampered']);
            $this->fail('update allowed');
        } catch (\LogicException) {
        }
        // even raw SQL is refused by the trigger
        $this->expectException(\Illuminate\Database\QueryException::class);
        \DB::table('audit_events')->where('id', $ev->id)->update(['event' => 'tampered']);
    }

    public function test_tampering_is_detected_by_the_chain(): void
    {
        $e = $this->sendEnvelope();
        \DB::unprepared('DROP TRIGGER audit_events_no_update');
        \DB::table('audit_events')->where('envelope_id', $e->id)->where('seq', 2)->update(['ip' => '6.6.6.6']);
        $chain = app(AuditLog::class)->verify($e);
        $this->assertFalse($chain['ok']);
        $this->assertSame(2, $chain['broken_at']);
    }

    public function test_draft_retention_notices_then_purges_and_keeps_tombstone(): void
    {
        $this->withUnencryptedCookie(Visitor::COOKIE, $this->guest)
            ->post('/envelopes', ['file' => new UploadedFile(self::pdf(1), 'draft.pdf', 'application/pdf', null, true)], ['Accept' => 'application/json'])->assertOk();
        $e = Envelope::latest('id')->first();
        $e->forceFill(['sender_email' => 'sam@example.com', 'sender_verified_at' => now(), 'last_activity_at' => now()->subDays(25)])->saveQuietly();
        $life = app(Lifecycle::class);
        $this->assertSame(1, $life->retention()['noticed']);
        $this->assertTrue(EmailLog::where('to_email', 'sam@example.com')->where('type', 'retention_notice')->exists());
        $this->assertNull($e->fresh()->purged_at, 'nothing is deleted at notice time');
        RetentionNotice::where('envelope_id', $e->id)->update(['purge_at' => now()->subMinute()]);
        $this->assertSame(1, $life->retention()['purged']);
        $e->refresh();
        $this->assertNotNull($e->purged_at);
        $this->assertFalse(is_dir($this->vaultRoot.'/'.$e->uuid));
        $this->assertTrue(app(AuditLog::class)->verify($e)['ok']);
        $this->assertNotEmpty($e->documents()->first()->sha256, 'hashes kept');
    }

    public function test_owner_deletion_of_completed_document_gives_grace_period(): void
    {
        $e = $this->sendEnvelope(signers: 1);
        $this->sign('alice@example.com');
        $e->refresh();
        $this->assertTrue($e->isCompleted());
        Livewire::withCookies([Visitor::COOKIE => $this->guest])->test(Show::class, ['envelope' => $e])->set('confirmTitle', $e->title)->call('requestDelete');
        $e->refresh();
        $this->assertNull($e->purged_at);
        $this->assertTrue($e->purge_after->isFuture());
        $this->assertTrue(EmailLog::where('to_email', 'alice@example.com')->where('type', 'retention_notice')->exists());
        // the verification record survives the purge
        app(Lifecycle::class)->purge($e, 'owner');
        $this->get('/verify/'.$e->verification_id)->assertOk()->assertSee($e->final_sha256);
    }

    public function test_guest_email_magic_link_gives_access_from_another_browser(): void
    {
        $e = $this->sendEnvelope();
        preg_match('#href="([^"]+/sender/magic[^"]+)"#', html_entity_decode($this->delivered($this->lastEmailTo('sam@example.com'))), $m);
        Visitor::reset();
        $other = (string) Str::uuid();
        $this->withUnencryptedCookie(Visitor::COOKIE, $other)->get(route('envelopes.show', $e))->assertNotFound();
        $this->withUnencryptedCookie(Visitor::COOKIE, $other)->get($m[1])->assertRedirect(route('envelopes.index'))->assertCookie(Visitor::SENDER_COOKIE);
        Visitor::reset();
        $this->withUnencryptedCookie(Visitor::COOKIE, $other)->withCookie(Visitor::SENDER_COOKIE, 'sam@example.com|'.(time() + 3600))
            ->get(route('envelopes.show', $e))->assertOk()->assertSee($e->title);
    }

    public function test_registering_claims_guest_envelopes(): void
    {
        $e = $this->sendEnvelope();
        $this->withUnencryptedCookie(Visitor::COOKIE, $this->guest);
        Livewire::test(\App\Livewire\Auth\Register::class)->set('name', 'Sam')->set('email', 'sam@example.com')->set('password', 'secret-password-1')
            ->call('register')->assertHasNoErrors();
        $this->assertNotNull($e->fresh()->user_id);
    }

    public function test_vault_files_are_encrypted_at_rest(): void
    {
        $e = $this->sendEnvelope();
        $raw = file_get_contents($this->vaultRoot.'/'.$e->documents[0]->path);
        $this->assertStringStartsWith('SSV1', $raw);
        $this->assertStringNotContainsString('%PDF', $raw);
        $this->assertSame($e->documents[0]->sha256, app(Vault::class)->sha256($e->documents[0]->path));
    }

    public function test_email_log_keeps_no_working_links_or_codes(): void
    {
        $e = $this->sendEnvelope();
        $invite = EmailLog::where('to_email', 'alice@example.com')->where('type', 'invite')->latest('id')->firstOrFail();
        $this->assertSame('sent', $invite->status);
        $this->assertStringContainsString('/s/', $this->delivered($invite), 'the real email carried the signing link');
        $this->assertDoesNotMatchRegularExpression('#/s/[A-Za-z0-9]{48}#', $invite->html);
        $this->assertStringContainsString('link-removed-after-delivery', $invite->html);
        $code = EmailLog::where('to_email', 'sam@example.com')->where('type', 'sender_code')->firstOrFail();
        $this->assertDoesNotMatchRegularExpression('/\d{6}/', strip_tags($code->html));
        $raw = \Illuminate\Support\Facades\DB::table('email_log')->where('id', $invite->id)->value('html');
        $this->assertStringNotContainsString('Review and sign', $raw, 'stored encrypted');
        // the sender's own notices come from TayonSign, not "Sam via TayonSign"
        $manage = collect(Http::recorded())->map(fn ($p) => $p[0]->data())->firstWhere('to', 'sam@example.com');
        $this->assertStringNotContainsString('via TayonSign', (string) ($manage['from_name'] ?? ''));
        $alice = collect(Http::recorded())->map(fn ($p) => $p[0]->data())->firstWhere('to', 'alice@example.com');
        $this->assertStringContainsString('via TayonSign', (string) $alice['from_name']);
    }

    public function test_guest_upload_from_a_script_is_refused(): void
    {
        $this->withHeaders(['User-Agent' => 'curl/8.5.0'])
            ->post('/envelopes', ['file' => new UploadedFile(self::pdf(1), 'a.pdf', 'application/pdf', null, true)], ['Accept' => 'application/json'])
            ->assertStatus(403);
        $this->assertSame(0, Envelope::count());
    }

    public function test_audit_json_stays_downloadable_after_purge(): void
    {
        $e = $this->sendEnvelope(signers: 1);
        $this->sign('alice@example.com');
        app(Lifecycle::class)->purge($e->fresh(), 'owner');
        $this->withUnencryptedCookie(Visitor::COOKIE, $this->guest)->get(route('envelopes.download', [$e, 'audit']))->assertOk()->assertJsonPath('chain.ok', true);
        $this->withUnencryptedCookie(Visitor::COOKIE, $this->guest)->get(route('envelopes.download', [$e, 'final']))->assertStatus(410);
    }

    public function test_unsubscribe_can_be_undone(): void
    {
        $e = $this->sendEnvelope();
        $r = $e->recipients->firstWhere('email', 'alice@example.com');
        $url = \Illuminate\Support\Facades\URL::signedRoute('unsubscribe.show', ['recipient' => $r->uuid]);
        $this->post($url)->assertRedirect();
        $this->assertTrue(\App\Models\Suppression::blocks('alice@example.com', 'sam@example.com'));
        $this->get($url)->assertOk()->assertSee(__('Changed your mind? Receive them again'));
        $this->post($url, ['undo' => 1])->assertRedirect();
        $this->assertFalse(\App\Models\Suppression::blocks('alice@example.com', 'sam@example.com'));
    }

    public function test_closed_envelope_retention_counts_from_closing_not_later_saves(): void
    {
        $e = $this->sendEnvelope();
        Livewire::withCookies([Visitor::COOKIE => $this->guest])->test(Show::class, ['envelope' => $e])->set('voidReason', 'Sent by mistake')->call('void');
        $e->refresh();
        $this->assertNotNull($e->closed_at);
        $days = config('simplesign.retention.closed_days');
        $e->forceFill(['closed_at' => now()->subDays($days)])->save(); // closed long ago, but just saved (updated_at = now)
        app(Lifecycle::class)->retention();
        $this->assertTrue(RetentionNotice::where('envelope_id', $e->id)->where('kind', 'closed_retention')->exists());
    }
}
