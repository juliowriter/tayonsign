<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/** PAdES B-T seal via pyHanko (ops/seal/seal.py): document-seal certificate + RFC 3161 timestamp. */
class Sealer
{
    public function enabled(): bool
    {
        return (bool) config('simplesign.seal.enabled');
    }

    /** Seal $in into $out. Returns pyHanko's summary (signer, timestamp, TSA, validation). */
    public function seal(string $in, string $out, string $reason): array
    {
        if (! $this->enabled()) {
            copy($in, $out);

            return ['ok' => false, 'signed' => false, 'disabled' => true];
        }
        $cmd = [config('simplesign.seal.python'), config('simplesign.seal.script'), 'sign', $in, $out, '--dir', config('simplesign.seal.dir'), '--reason', $reason,
            '--location', (string) parse_url((string) config('app.url'), PHP_URL_HOST), '--contact', (string) config('mail.from.address')];
        foreach (config('simplesign.seal.tsa_urls') as $url) {
            $cmd[] = '--tsa';
            $cmd[] = $url;
        }
        $r = Process::timeout(120)->run($cmd);
        $json = json_decode(trim($r->output()), true);
        if (! is_array($json) || empty($json['ok']) || ! is_file($out)) {
            throw new RuntimeException('Sealing failed: '.mb_substr(($json['error'] ?? '').' '.json_encode($json['tsa_errors'] ?? []).' '.$r->errorOutput(), 0, 800));
        }

        return $json;
    }

    /** Validate the embedded seal of a PDF (null when sealing is disabled). */
    public function validate(string $file): ?array
    {
        if (! $this->enabled()) {
            return null;
        }
        $r = Process::timeout(60)->run([config('simplesign.seal.python'), config('simplesign.seal.script'), 'validate', $file, '--dir', config('simplesign.seal.dir')]);
        $json = json_decode(trim($r->output()), true);

        return is_array($json) ? $json : ['ok' => false, 'error' => 'validator returned no result'];
    }

    public function caCertificatePath(): string
    {
        return rtrim(config('simplesign.seal.dir'), '/').'/ca-cert.pem';
    }
}
