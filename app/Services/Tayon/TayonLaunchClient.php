<?php

namespace App\Services\Tayon;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** POST {TAYON_APP_URL}/api/v1/free-tools/exchange. One call per code, never retried (the code is consumed even on failure). */
class TayonLaunchClient implements TayonLaunch
{
    public function __construct(protected string $appUrl, protected ?string $secret) {}

    public function exchange(string $code): array
    {
        if (! $this->secret) {
            Log::error('tayon launch: TAYON_LAUNCH_SECRET is not set');
            throw new TayonLaunchException('unauthorized');
        }
        try {
            $res = Http::asJson()->acceptJson()->withToken($this->secret)->timeout(10)->connectTimeout(5)
                ->post($this->appUrl.'/api/v1/free-tools/exchange', ['code' => $code]);
        } catch (Throwable $e) {
            Log::warning('tayon launch: exchange unreachable', ['error' => class_basename($e)]);
            throw new TayonLaunchException('unavailable');
        }

        $data = $res->json('data');
        if ($res->successful() && $res->json('success') && is_array($data) && ! empty($data['tayon_account_uid']) && ! empty($data['email'])) {
            return $data;
        }

        $kind = match ($res->status()) {
            401, 403 => 'unauthorized',
            404 => 'not_found',
            429 => 'rate_limited',
            default => 'unavailable',
        };
        if ($kind === 'unauthorized') {
            Log::error('tayon launch: exchange refused our secret (check TAYON_LAUNCH_SECRET)', ['status' => $res->status()]);
        } elseif ($kind === 'unavailable') {
            Log::warning('tayon launch: unexpected exchange response', ['status' => $res->status()]);
        }

        throw new TayonLaunchException($kind);
    }
}
