<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyHostTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://sign.tayon.app']);
    }

    public function test_old_and_alternate_hosts_are_served_without_redirect_but_canonical_points_to_app_url(): void
    {
        config(['simplesign.legacy_hosts' => []]);
        foreach (['simplesign.tayon.app', 'alt.example.com'] as $host) {
            $html = $this->get("https://$host/verify")->assertOk()->getContent();
            $this->assertStringContainsString('<link rel="canonical" href="https://sign.tayon.app/verify">', $html);
            $this->assertStringContainsString('hreflang="pt-BR" href="https://sign.tayon.app/', $html);
            // navigation stays on the host the visitor used
            $this->assertStringContainsString('href="https://'.$host.'/documents"', $html);
        }
        $this->assertStringContainsString('<loc>https://sign.tayon.app', $this->get('https://simplesign.tayon.app/sitemap.xml')->getContent());
    }

    public function test_optional_redirect_when_a_legacy_host_is_configured(): void
    {
        config(['simplesign.legacy_hosts' => ['simplesign.tayon.app']]);
        $this->get('https://simplesign.tayon.app/verify/ABC123?x=1')
            ->assertStatus(301)->assertRedirect('https://sign.tayon.app/verify/ABC123?x=1');
        $this->assertNotEquals(301, $this->get('https://simplesign.tayon.app/verify?signature=abc')->getStatusCode());
        $this->get('https://alt.example.com/verify')->assertOk();
    }
}
