<?php

namespace App\Services\Tayon;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class TayonSignClient implements TayonSign
{
    public function __construct(protected string $baseUrl) {}

    public function me(string $token): array
    {
        return $this->call($token, 'get', '/me');
    }

    public function searchContacts(string $token, string $search, ?string $cursor = null, int $limit = 20): array
    {
        $d = $this->call($token, 'get', '/contacts', array_filter(['search' => $search, 'cursor' => $cursor, 'limit' => $limit]));

        return ['contacts' => $d['contacts'] ?? [], 'next_cursor' => $d['next_cursor'] ?? null];
    }

    public function contact(string $token, string $uid): array
    {
        return $this->call($token, 'get', '/contacts/'.rawurlencode($uid))['contact'] ?? [];
    }

    public function contactFiles(string $token, string $contactUid): array
    {
        return $this->call($token, 'get', '/contacts/'.rawurlencode($contactUid).'/files', ['type' => 'pdf'])['files'] ?? [];
    }

    public function downloadFile(string $token, string $fileUid, string $dest, int $maxBytes): array
    {
        $meta = $this->call($token, 'get', '/files/'.rawurlencode($fileUid))['file'] ?? [];
        if (($meta['bytes'] ?? 0) > $maxBytes) {
            throw new TayonException(__('This file is too large.'), 'too_large');
        }
        try {
            $res = $this->http($token)->timeout(60)->withOptions(['sink' => $dest])->get($this->url('/files/'.rawurlencode($fileUid).'/download'));
        } catch (ConnectionException $e) {
            throw new TayonException(__('Tayon could not be reached. Try again in a moment.'), 'error');
        }
        if (! $res->successful()) {
            @unlink($dest);
            $this->fail($res);
        }
        if (filesize($dest) > $maxBytes) {
            @unlink($dest);
            throw new TayonException(__('This file is too large.'), 'too_large');
        }

        return $meta;
    }

    public function uploadContactFile(string $token, string $contactUid, string $path, string $filename, string $idempotencyKey): array
    {
        try {
            $res = $this->http($token)->timeout(120)
                ->attach('file', fopen($path, 'rb'), $filename, ['Content-Type' => 'application/pdf'])
                ->post($this->url('/contacts/'.rawurlencode($contactUid).'/files'), ['idempotency_key' => $idempotencyKey, 'source' => 'simplesign']);
        } catch (ConnectionException $e) {
            throw new TayonException(__('Tayon could not be reached. Try again in a moment.'), 'error');
        }

        return $this->unwrap($res)['file'] ?? [];
    }

    public function addNote(string $token, string $contactUid, string $text, string $idempotencyKey): void
    {
        $this->call($token, 'post', '/contacts/'.rawurlencode($contactUid).'/notes', ['note' => $text, 'idempotency_key' => $idempotencyKey]);
    }

    public function addTags(string $token, string $contactUid, array $tags): void
    {
        $this->call($token, 'post', '/contacts/'.rawurlencode($contactUid).'/tags', ['tags' => array_values($tags)]);
    }

    public function event(string $token, string $contactUid, string $type, array $data, string $idempotencyKey): void
    {
        $this->call($token, 'post', '/contacts/'.rawurlencode($contactUid).'/events', ['type' => $type, 'data' => $data, 'idempotency_key' => $idempotencyKey]);
    }

    public function upsertContact(string $token, string $email, string $name, ?string $company = null): array
    {
        [$first, $last] = array_pad(explode(' ', trim($name), 2), 2, '');

        return $this->call($token, 'post', '/contacts', array_filter(['email' => $email, 'first_name' => $first, 'last_name' => $last, 'company' => $company]))['contact'] ?? [];
    }

    protected function url(string $path): string
    {
        return rtrim($this->baseUrl, '/').'/api/v1/sign'.$path;
    }

    protected function http(string $token): PendingRequest
    {
        return Http::withToken($token)->acceptJson()->withUserAgent('TayonSign/1.0 (+https://sign.tayon.app)');
    }

    protected function call(string $token, string $method, string $path, array $data = []): array
    {
        try {
            $req = $this->http($token)->timeout(30)->retry(2, 300, fn ($e) => $e instanceof ConnectionException, throw: false);
            $res = $method === 'get' ? $req->get($this->url($path), $data) : $req->asJson()->post($this->url($path), $data);
        } catch (ConnectionException $e) {
            throw new TayonException(__('Tayon could not be reached. Try again in a moment.'), 'error');
        }

        return $this->unwrap($res);
    }

    protected function unwrap(Response $res): array
    {
        if (! $res->successful() || $res->json('success') !== true) {
            $this->fail($res);
        }

        return (array) $res->json('data', []);
    }

    protected function fail(Response $res): never
    {
        $msg = (string) ($res->json('error') ?? $res->json('message') ?? '');
        throw match (true) {
            $res->status() === 401 => new TayonException(__('Tayon did not accept this key. Check that it is an active Integration Key.'), 'auth'),
            $res->status() === 403 => new TayonException($msg ?: __('This Tayon key does not have permission for this action.'), 'forbidden'),
            $res->status() === 404 => new TayonException(__('Not found in Tayon.'), 'not_found'),
            $res->status() === 413 => new TayonException(__('This file is too large for Tayon.'), 'too_large'),
            $res->status() === 429 => new TayonException(__('Tayon is busy. Try again in a moment.'), 'rate_limit', (int) $res->header('Retry-After')),
            default => new TayonException($msg ?: __('Tayon returned an error (:s).', ['s' => $res->status()]), 'error'),
        };
    }
}
