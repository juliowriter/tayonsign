<?php

namespace App\Services\Tayon;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** POST {TAYON_API_URL}/api/validate-email with a Tayon Integration Key. Fails open. */
class ContactApiEmailValidator implements EmailValidator
{
    public function __construct(protected string $baseUrl, protected ?string $token) {}

    public function check(string $email): array
    {
        if (! $this->token) {
            return $this->open('no token configured');
        }
        try {
            $res = Http::baseUrl(rtrim($this->baseUrl, '/'))->withToken($this->token)->acceptJson()->asJson()
                ->timeout(12)->post('/api/validate-email', ['email' => $email]);
            $json = $res->json();
            if (! $res->successful() || ! is_array($json) || ($json['success'] ?? false) !== true) {
                return $this->open('HTTP '.$res->status().' '.mb_substr($res->body(), 0, 200));
            }
            $d = $json['data'] ?? [];
            $result = ($d['result'] ?? 'valid') === 'bad' ? 'bad' : 'valid';

            return ['result' => $result, 'reason' => $d['reason'] ?? null, 'suggestion' => $d['suggestion'] ?? null, 'fail_open' => false];
        } catch (Throwable $e) {
            return $this->open($e->getMessage());
        }
    }

    protected function open(string $why): array
    {
        Log::warning('validate-email failed open: '.$why);

        return ['result' => 'valid', 'reason' => null, 'suggestion' => null, 'fail_open' => true];
    }
}
