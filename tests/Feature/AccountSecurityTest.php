<?php

namespace Tests\Feature;

use App\Livewire\Account\Profile;
use App\Livewire\Auth\ForgotPassword;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['send.rexset.com/*' => Http::response(['success' => true], 200)]);
    }

    protected function sentTo(string $email): string
    {
        $hit = collect(Http::recorded())->map(fn ($p) => $p[0]->data())->filter(fn ($d) => ($d['to'] ?? null) === $email)->last();
        $this->assertNotNull($hit, "email sent to $email");

        return (string) $hit['body'];
    }

    public function test_email_change_needs_the_code_sent_to_the_new_address(): void
    {
        $u = User::factory()->create(['email' => 'old@example.com']);
        $lw = Livewire::actingAs($u)->test(Profile::class)->set('email', 'new@example.com')->call('saveProfile')->assertHasNoErrors()
            ->assertSet('pendingEmail', 'new@example.com');
        $this->assertSame('old@example.com', $u->fresh()->email, 'not changed before the code');
        $lw->set('emailCode', '000000')->call('confirmEmailChange')->assertHasErrors('emailCode');
        preg_match('/(\d{6})/', strip_tags($this->sentTo('new@example.com')), $m);
        $lw->set('emailCode', $m[1])->call('confirmEmailChange')->assertHasNoErrors();
        $this->assertSame('new@example.com', $u->fresh()->email);
    }

    public function test_password_reset_email_is_queued_and_logged_without_its_link(): void
    {
        $u = User::factory()->create(['email' => 'pat@example.com']);
        Livewire::test(ForgotPassword::class)->set('email', 'pat@example.com')->call('send')->assertSet('sent', true);
        $log = EmailLog::where('type', 'password_reset')->where('to_email', 'pat@example.com')->firstOrFail();
        $this->assertSame('sent', $log->status);
        $this->assertStringContainsString('/reset-password/', $this->sentTo('pat@example.com'));
        $this->assertStringNotContainsString('/reset-password/', $log->html);
    }
}
