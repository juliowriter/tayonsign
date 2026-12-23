<?php

namespace App\Services\Tayon;

use Illuminate\Support\Facades\Cache;

/** Deterministic demo CRM (TAYON_SIGN_FAKE=true) until the /api/v1/sign endpoints are live. */
class FakeTayonSign implements TayonSign
{
    protected function guard(string $token): void
    {
        if ($token === '' || str_starts_with($token, 'invalid')) {
            throw new TayonException(__('Tayon did not accept this key. Check that it is an active Integration Key.'), 'auth');
        }
    }

    protected function people(): array
    {
        $first = ['Olivia', 'Liam', 'Emma', 'Noah', 'Ava', 'Elijah', 'Sophia', 'James', 'Isabella', 'Lucas', 'Mia', 'Mason', 'Amelia', 'Ethan', 'Harper', 'Logan', 'Ana', 'João', 'María', 'Carlos'];
        $last = ['Smith', 'Johnson', 'Williams', 'Brown', 'Jones', 'Garcia', 'Miller', 'Davis', 'Rodriguez', 'Martinez', 'Silva', 'Santos', 'López', 'Wilson'];
        $companies = ['Sunrise Realty', 'Blue Harbor Homes', 'Acme Corp', 'Northwind', 'Keystone Properties', 'Lumen Studio', null];
        $out = [];
        for ($i = 0; $i < 120; $i++) {
            $f = $first[$i % count($first)];
            $l = $last[($i * 7) % count($last)];
            $uid = 'demo'.str_pad((string) $i, 16, '0', STR_PAD_LEFT);
            $out[$uid] = ['uid' => $uid, 'first_name' => $f, 'last_name' => $l, 'name' => "$f $l",
                'email' => strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', "$f.$l")).($i > 19 ? $i : '').'@example.com',
                'phone' => '+1 407 555 '.str_pad((string) (1000 + $i), 4, '0'), 'company' => $companies[$i % count($companies)]];
        }

        return $out;
    }

    public function me(string $token): array
    {
        $this->guard($token);

        return ['account' => ['name' => 'Demo Realty (demo mode)'], 'permissions' => ['contacts_read' => true, 'contacts_write' => true, 'files_read' => true, 'files_write' => true], 'max_upload_bytes' => 25 * 1048576];
    }

    public function searchContacts(string $token, string $search, ?string $cursor = null, int $limit = 20): array
    {
        $this->guard($token);
        $q = mb_strtolower(trim($search));
        $rows = array_values(array_filter($this->people(), fn ($c) => $q === '' || str_contains(mb_strtolower($c['name'].' '.$c['email'].' '.$c['company']), $q)));
        $start = $cursor ? (int) base64_decode($cursor) : 0;
        $page = array_slice($rows, $start, $limit);

        return ['contacts' => $page, 'next_cursor' => $start + $limit < count($rows) ? base64_encode((string) ($start + $limit)) : null];
    }

    public function contact(string $token, string $uid): array
    {
        $this->guard($token);

        return $this->people()[$uid] ?? throw new TayonException(__('Not found in Tayon.'), 'not_found');
    }

    public function contactFiles(string $token, string $contactUid): array
    {
        $this->contact($token, $contactUid);

        return [['uid' => 'file-'.$contactUid, 'name' => 'Purchase agreement (demo).pdf', 'mime' => 'application/pdf', 'bytes' => 9000, 'created_at' => now()->subDays(3)->toIso8601String()]];
    }

    public function downloadFile(string $token, string $fileUid, string $dest, int $maxBytes): array
    {
        $this->guard($token);
        $pdf = new \TCPDF('P', 'pt', 'LETTER');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();
        $pdf->SetFont('helvetica', 'B', 18);
        $pdf->Write(0, "Residential Purchase Agreement (demo)\n\n");
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Write(0, "This demo document comes from the fake Tayon CRM.\n\nBuyer: ____________________\n\nSeller: ____________________\n\nPrice: $ ____________\n\n");
        $pdf->Output($dest, 'F');

        return ['uid' => $fileUid, 'name' => 'Purchase agreement (demo).pdf', 'mime' => 'application/pdf', 'bytes' => filesize($dest)];
    }

    public function uploadContactFile(string $token, string $contactUid, string $path, string $filename, string $idempotencyKey): array
    {
        $this->guard($token);
        Cache::put('fake-tayon:upload:'.$idempotencyKey, [$contactUid, $filename, filesize($path)], 3600);

        return ['uid' => 'up-'.substr(md5($idempotencyKey), 0, 12), 'name' => $filename, 'mime' => 'application/pdf', 'bytes' => filesize($path), 'created_at' => now()->toIso8601String()];
    }

    public function addNote(string $token, string $contactUid, string $text, string $idempotencyKey): void
    {
        $this->guard($token);
    }

    public function addTags(string $token, string $contactUid, array $tags): void
    {
        $this->guard($token);
    }

    public function event(string $token, string $contactUid, string $type, array $data, string $idempotencyKey): void
    {
        $this->guard($token);
    }

    public function upsertContact(string $token, string $email, string $name, ?string $company = null): array
    {
        $this->guard($token);
        foreach ($this->people() as $c) {
            if ($c['email'] === mb_strtolower($email)) {
                return $c;
            }
        }

        return ['uid' => 'new'.substr(md5($email), 0, 16), 'name' => $name, 'email' => $email, 'company' => $company];
    }
}
