<?php

namespace Tests\Feature;

use App\Livewire\Auth\TayonLink;
use App\Models\TayonConnection;
use App\Models\User;
use App\Services\Tayon\EmailValidator;
use App\Services\Tayon\FakeTayonLaunch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Tayon → Apps → Doc Sign: /tayon/connect, confirm-once linking (TAYON-LAUNCH-CONTRACT.md tests). */
class TayonLaunchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FakeTayonLaunch::reset();
        Http::fake(['send.rexset.com/*' => Http::response(['success' => true], 200)]);
    }

    protected function launch(array $payload = [])
    {
        return $this->get('/tayon/connect?code='.FakeTayonLaunch::issue($payload));
    }

    protected function automatic(User $u): ?TayonConnection
    {
        return $u->tayonConnections()->where('source', 'tayon_launch')->first();
    }

    public function test_a_new_user_is_created_logged_in_and_connected(): void
    {
        $this->app->bind(EmailValidator::class, fn () => throw new \LogicException('the launch must not re-validate the email'));

        $r = $this->launch(['tayon_account_uid' => 'Qm3xNEW', 'email' => 'Ana@Example.com', 'locale' => 'es']);

        $r->assertRedirect(\App\Support\Seo::url('home', 'es'));
        $r->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $u = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertSame('Ana Souza', $u->name);
        $this->assertSame('Qm3xNEW', $u->tayon_account_uid);
        $this->assertSame('tayon', $u->created_via);
        $this->assertSame('es', $u->locale);
        $this->assertAuthenticatedAs($u);
        $this->assertSame('es', session('locale'));
        $c = $this->automatic($u);
        $this->assertSame(str_repeat('k', 40), $c->token);
        $this->assertSame('Tayon (automatic)', $c->label);
        $this->assertSame($c->id, $u->tayonConnection()->id, 'the automatic connection is the one in use');
        $this->assertNotSame(str_repeat('k', 40), \DB::table('tayon_connections')->value('token'), 'stored encrypted');
        $this->assertSame(__('Connected to Tayon as :email.', ['email' => 'ana@example.com']), session('toast'));
        $this->get('/account')->assertOk()->assertSee(__('Automatic (from Tayon)'));
    }

    public function test_a_linked_user_is_logged_in_and_the_token_is_updated(): void
    {
        $u = User::factory()->create(['email' => 'pat@example.com', 'locale' => 'en']);
        $u->forceFill(['tayon_account_uid' => 'UIDPAT'])->save();
        $u->tayonConnections()->create(['source' => 'tayon_launch', 'token' => 'old-token-123', 'label' => 'Tayon (automatic)']);
        $manual = $u->tayonConnections()->create(['source' => 'manual', 'token' => 'manual-key-123', 'label' => 'Tayon', 'last_used_at' => now()->subDay()]);

        // Tayon's email changed and its locale differs: the uid still matches, and the user's own locale is kept
        $this->launch(['tayon_account_uid' => 'UIDPAT', 'email' => 'other@example.com', 'locale' => 'pt_BR', 'integration_key' => 'new-token-456'])
            ->assertRedirect(\App\Support\Seo::url('home', 'en'));

        $this->assertAuthenticatedAs($u);
        $this->assertSame(1, $u->tayonConnections()->where('source', 'tayon_launch')->count());
        $this->assertSame('new-token-456', $this->automatic($u)->token);
        $this->assertSame('new-token-456', $u->tayonConnection()->token, 'selected right after the launch');
        $this->assertNotNull($manual->fresh());
        $this->assertSame('pat@example.com', $u->fresh()->email);
        $this->assertSame('en', session('locale'));
    }

    public function test_an_unlinked_password_user_must_confirm_with_the_password(): void
    {
        $u = User::factory()->create(['email' => 'lee@example.com', 'password' => 'right-password']);
        $this->launch(['tayon_account_uid' => 'UIDLEE', 'email' => 'lee@example.com'])->assertRedirect(route('tayon.link'));
        $this->assertGuest();
        $this->assertNull($u->fresh()->tayon_account_uid);

        $this->get(route('tayon.link'))->assertOk()->assertSee('lee@example.com');
        Livewire::test(TayonLink::class)->set('password', 'wrong-password')->call('confirmPassword')->assertHasErrors('password');
        $this->assertNull($u->fresh()->tayon_account_uid, 'a wrong password does not link');
        $this->assertGuest();

        Livewire::test(TayonLink::class)->set('password', 'right-password')->call('confirmPassword')->assertRedirect(\App\Support\Seo::url('home'));
        $this->assertSame('UIDLEE', $u->fresh()->tayon_account_uid);
        $this->assertSame('password', $u->fresh()->created_via);
        $this->assertAuthenticatedAs($u);
        $this->assertNotNull($this->automatic($u));
        $this->assertNull(session('tayon_pending_link'));
    }

    protected function emailedLink(string $email): string
    {
        $hit = collect(Http::recorded())->map(fn ($p) => $p[0]->data())->filter(fn ($d) => ($d['to'] ?? null) === $email)->last();
        $this->assertNotNull($hit, "email sent to $email");
        preg_match('#https?://[^"\s]+/tayon/link/confirm/[^"\s]+#', html_entity_decode((string) $hit['body']), $m);
        $this->assertNotEmpty($m);

        return $m[0];
    }

    public function test_the_email_link_links_in_the_same_session(): void
    {
        $u = User::factory()->create(['email' => 'kim@example.com']);
        $this->launch(['tayon_account_uid' => 'UIDKIM', 'email' => 'kim@example.com'])->assertRedirect(route('tayon.link'));
        Livewire::test(TayonLink::class)->call('emailLink')->assertSet('sent', true);
        $url = $this->emailedLink('kim@example.com');

        $this->get($url)->assertRedirect(\App\Support\Seo::url('home'));
        $this->assertSame('UIDKIM', $u->fresh()->tayon_account_uid);
        $this->assertAuthenticatedAs($u);
        $this->assertDatabaseHas('email_log', ['type' => 'tayon_link', 'to_email' => 'kim@example.com']);
    }

    public function test_the_email_link_does_not_work_in_another_session(): void
    {
        $u = User::factory()->create(['email' => 'max@example.com']);
        $this->launch(['tayon_account_uid' => 'UIDMAX', 'email' => 'max@example.com']);
        Livewire::test(TayonLink::class)->call('emailLink');
        $url = $this->emailedLink('max@example.com');

        $this->flushSession(); // another browser
        $this->get($url)->assertOk()->assertSee(__('Back to Tayon'));
        $this->assertNull($u->fresh()->tayon_account_uid);
        $this->assertGuest();

        // a tampered link is refused too, even in the right session
        $this->launch(['tayon_account_uid' => 'UIDMAX', 'email' => 'max@example.com']);
        $this->get($url)->assertOk()->assertSee(__('Back to Tayon'));
        $this->assertNull($u->fresh()->tayon_account_uid, 'old nonce no longer matches');
    }

    public function test_cancel_leaves_both_accounts_untouched(): void
    {
        $u = User::factory()->create(['email' => 'sam@example.com']);
        $this->launch(['tayon_account_uid' => 'UIDSAM', 'email' => 'sam@example.com']);
        Livewire::test(TayonLink::class)->call('cancel');
        $this->assertNull(session('tayon_pending_link'));
        $this->assertNull($u->fresh()->tayon_account_uid);
        $this->assertSame(1, User::count());
        $this->get(route('tayon.link'))->assertRedirect(route('login'));
    }

    public function test_a_used_or_expired_code_shows_the_friendly_page_without_looping(): void
    {
        $code = FakeTayonLaunch::issue(['tayon_account_uid' => 'UIDONE', 'email' => 'one@example.com']);
        $this->get('/tayon/connect?code='.$code)->assertRedirect();
        auth()->logout();

        $r = $this->get('/tayon/connect?code='.$code);
        $r->assertOk()->assertSee(__('This link has expired. Open the tool again from Tayon.'))->assertSee(config('services.tayon.app_url'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $r->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get('/tayon/connect')->assertOk()->assertSee(__('Back to Tayon'));
        $this->assertCount(2, FakeTayonLaunch::$calls, 'a malformed code is not sent to Tayon');

        $this->get('/tayon/connect?code='.FakeTayonLaunch::failWith('unavailable'))->assertOk()->assertSee(__('We could not reach Tayon right now. Please try again in a few minutes.'));
        $this->assertGuest();
    }

    public function test_a_null_key_signs_in_and_keeps_manual_connections(): void
    {
        $u = User::factory()->create(['email' => 'nia@example.com']);
        $u->forceFill(['tayon_account_uid' => 'UIDNIA'])->save();
        $manual = $u->tayonConnections()->create(['source' => 'manual', 'token' => 'manual-key-123', 'label' => 'Tayon']);

        $this->launch(['tayon_account_uid' => 'UIDNIA', 'email' => 'nia@example.com', 'integration_key' => null])->assertRedirect();

        $this->assertAuthenticatedAs($u);
        $this->assertNotNull($manual->fresh());
        $this->assertNull($this->automatic($u));
        $this->assertSame($manual->id, $u->tayonConnection()->id);
    }

    public function test_a_different_signed_in_user_is_logged_out_first(): void
    {
        $other = User::factory()->create(['email' => 'other@example.com']);
        $this->actingAs($other);

        $this->launch(['tayon_account_uid' => 'UIDZOE', 'email' => 'zoe@example.com'])->assertRedirect();

        $zoe = User::where('email', 'zoe@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($zoe);
        $this->assertNull($other->fresh()->tayon_account_uid);
    }

    public function test_blocked_and_admin_users_are_refused(): void
    {
        $b = User::factory()->create(['email' => 'blocked@example.com']);
        $b->forceFill(['status' => 'blocked', 'tayon_account_uid' => 'UIDBLK'])->save();
        $this->launch(['tayon_account_uid' => 'UIDBLK', 'email' => 'blocked@example.com'])
            ->assertOk()->assertSee(__('This account has been blocked. Contact support if you think this is a mistake.'));
        $this->assertGuest();

        $a = User::factory()->create(['email' => 'admin@example.com']);
        $a->forceFill(['is_admin' => true])->save();
        $this->launch(['tayon_account_uid' => 'UIDADM', 'email' => 'admin@example.com'])
            ->assertOk()->assertSee(__('Admin accounts cannot be opened from Tayon. Sign in with your password.'));
        $this->assertGuest();
        $this->assertNull($a->fresh()->tayon_account_uid);
        $this->assertNull(session('tayon_pending_link'));
    }

    public function test_a_pasted_key_keeps_the_automatic_connection(): void
    {
        $this->launch(['tayon_account_uid' => 'UIDPAN', 'email' => 'pan@example.com']);
        $u = User::where('email', 'pan@example.com')->firstOrFail();
        $this->travel(1)->minutes();

        Livewire::actingAs($u)->test(\App\Livewire\TayonPanel::class)->call('openPanel', 'contacts')
            ->set('token', 'demo-integration-key')->call('connect')->assertSet('error', null);

        $this->assertNotNull($this->automatic($u));
        $this->assertSame('demo-integration-key', $u->tayonConnection()->token, 'the key just pasted is the one in use');
    }
}
