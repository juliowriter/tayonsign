<?php

namespace Tests\Feature;

use App\Services\Sealer;
use Tests\TestCase;

/** Real PAdES sealing with pyHanko + a TSA. Skipped where the venv or the dev seal keys are missing. */
class SealingTest extends TestCase
{
    public function test_seal_and_validate(): void
    {
        $dir = '/etc/simplesign/dev';
        if (! is_executable('/opt/simplesign/pyhanko/bin/python') || ! is_readable($dir.'/seal-key.pem')) {
            $this->markTestSkipped('pyHanko or the dev seal keys are not installed here.');
        }
        config(['simplesign.seal.enabled' => true, 'simplesign.seal.dir' => $dir, 'simplesign.seal.python' => '/opt/simplesign/pyhanko/bin/python']);
        $in = EnvelopeFlowTest::pdf(1);
        $out = $in.'.sealed.pdf';
        $info = app(Sealer::class)->seal($in, $out, 'test');
        $this->assertTrue($info['ok']);
        $this->assertNotEmpty($info['timestamp']);
        $v = app(Sealer::class)->validate($out);
        $this->assertTrue($v['ok'] && $v['entire_file'] && $v['timestamp_valid']);
        // one appended byte = no longer the sealed file
        file_put_contents($out, "\n%tamper", FILE_APPEND);
        $this->assertFalse(app(Sealer::class)->validate($out)['ok']);
        @unlink($in);
        @unlink($out);
    }
}
