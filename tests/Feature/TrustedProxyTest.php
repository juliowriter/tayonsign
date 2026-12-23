<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** The client IP is evidence: only a trusted proxy may set it. */
class TrustedProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::get('/_ip', fn () => request()->ip().' '.request()->getHost());
    }

    private function seen(string $remote, string $forwardedFor): string
    {
        return $this->call('GET', 'https://sign.example.com/_ip', server: [
            'REMOTE_ADDR' => $remote, 'HTTP_X_FORWARDED_FOR' => $forwardedFor, 'HTTP_X_FORWARDED_HOST' => 'evil.example.com',
        ])->assertOk()->getContent();
    }

    public function test_a_direct_request_cannot_fake_its_ip_or_host(): void
    {
        $this->assertSame('198.51.100.7 sign.example.com', $this->seen('198.51.100.7', '1.2.3.4'));
    }

    public function test_the_visitor_ip_is_used_behind_cloudflare_even_with_a_faked_header(): void
    {
        foreach (['172.64.0.9', '2606:4700::1'] as $edge) {
            $this->assertStringStartsWith('198.51.100.7 ', $this->seen($edge, '1.2.3.4, 198.51.100.7'));
        }
    }

    public function test_another_proxy_can_be_configured(): void
    {
        config(['trustedproxy.proxies' => '10.0.0.5, 10.0.0.6']);
        $this->assertStringStartsWith('198.51.100.7 ', $this->seen('10.0.0.6', '198.51.100.7'));
        $this->assertStringStartsWith('172.64.0.9 ', $this->seen('172.64.0.9', '198.51.100.7'));
    }
}
