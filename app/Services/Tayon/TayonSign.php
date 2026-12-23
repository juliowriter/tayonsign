<?php

namespace App\Services\Tayon;

/**
 * The Tayon CRM endpoints TayonSign uses (app.tayon.ai /api/v1/sign/*).
 * The token is the user's Tayon Integration Key. Methods throw TayonException (kind: auth | forbidden |
 * not_found | rate_limit | too_large | error).
 *
 * Contact shape: [uid, first_name, last_name, name, email, phone, company]
 * File shape:    [uid, name, mime, bytes, created_at]
 */
interface TayonSign
{
    /** @return array{account: array{name: string}, permissions: array{contacts_read: bool, contacts_write: bool, files_read: bool, files_write: bool}, max_upload_bytes: int} */
    public function me(string $token): array;

    /** @return array{contacts: array<int, array>, next_cursor: ?string} */
    public function searchContacts(string $token, string $search, ?string $cursor = null, int $limit = 20): array;

    public function contact(string $token, string $uid): array;

    /** @return array<int, array> PDF files attached to a contact */
    public function contactFiles(string $token, string $contactUid): array;

    /** Download a contact file to $dest (refuses files over $maxBytes). Returns the file item. */
    public function downloadFile(string $token, string $fileUid, string $dest, int $maxBytes): array;

    /** Attach a private file to a contact. Idempotent on $idempotencyKey. Returns the file item. */
    public function uploadContactFile(string $token, string $contactUid, string $path, string $filename, string $idempotencyKey): array;

    public function addNote(string $token, string $contactUid, string $text, string $idempotencyKey): void;

    public function addTags(string $token, string $contactUid, array $tags): void;

    /** Emit an automation event (e.g. document_signed) on the contact's timeline. */
    public function event(string $token, string $contactUid, string $type, array $data, string $idempotencyKey): void;

    /** Find a contact by email or create it. Returns the contact. */
    public function upsertContact(string $token, string $email, string $name, ?string $company = null): array;
}
