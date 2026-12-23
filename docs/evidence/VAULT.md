# Vault (encrypted file storage)

`App\Services\Vault` is the **only** way the app reads or writes files: uploaded PDFs, signature images, sealed PDFs, certificates, template copies and exports. This page documents the file format, the master key, every public method, the path layout and the temp-file rules.

---

## File format (`SSV1`)
```
"SSV1" (4) | nonce (24) | secretbox(file_key, nonce, master_key) (48) | secretstream header (24) | chunk*
chunk = uint32 big-endian length | XChaCha20-Poly1305 ciphertext of ≤ 64 KiB plaintext
```
- **Per-file key:** each file gets its own random `crypto_secretstream_xchacha20poly1305` key. That key is wrapped with libsodium `crypto_secretbox` under the master key.
- **Tags:** the last chunk carries `TAG_FINAL`, so a truncated file fails to decrypt ("Vault file truncated."). Tampered data fails authentication ("Vault file corrupted.").
- **Wrong key:** the master key does not open the wrapped file key → "Vault key mismatch.".
- **Atomic writes:** each file is written to `{path}.tmp-{rand}`, `chmod 0660`, then renamed into place. Folders are created `0770`.

## Master key
- **Where it is:** `SS_VAULT_KEY` (`config('simplesign.vault.key')`), base64 of 32 random bytes (`openssl rand -base64 32`). It is **separate from `APP_KEY`**, and each environment has its own.
- **Losing it** makes every stored document unreadable. It is kept only in the server `.env` and the encrypted `.env` backup (see `docs/environments/`).
- **Never rotate it** without writing a re-encryption script first.
- **Invalid value:** a value that is not base64 of 32 bytes throws "SS_VAULT_KEY must be base64 of 32 random bytes.".

## Root and path layout
Root: `config('simplesign.vault.root')` = `storage/app/private/vault`. It is outside the web root and must never be overwritten by a deploy.

| Path (relative) | Content | Written by |
|-----------------|---------|-----------|
| `{envelope uuid}/docs/{document uuid}.pdf` | normalized PDF presented for signature | `EnvelopeService::addDocument`, `Templates` (envelope from a template) |
| `{envelope uuid}/sig/{recipient uuid}-{kind}-{rand6}.png` | adopted signature / initials PNG | `EnvelopeService::adopt` |
| `{envelope uuid}/final/{ID}-signed.pdf` | sealed completed PDF | `FinalizeEnvelopeJob` |
| `{envelope uuid}/final/{ID}-certificate.pdf` | sealed standalone certificate | `FinalizeEnvelopeJob` |
| `templates/{template uuid}/{document uuid}.pdf` | template document copies | `Templates::fromEnvelope` |
| `exports/{export uuid}.zip` | account export ZIP | `ExportJob` |

Paths are relative. `absolute()` rejects any path containing `..` or starting with `/` ("Invalid vault path.").

## Public methods
| Method | Description |
|--------|-------------|
| `root(): string` | vault root without the trailing slash |
| `absolute(string $rel): string` | safe absolute path (path traversal refused) |
| `exists(string $rel): bool` | file exists |
| `putFile(string $sourcePath, string $rel): void` | encrypt a plaintext file (streamed in 64 KiB chunks) |
| `putContents(string $contents, string $rel): void` | encrypt a string (an empty string gets one empty final chunk) |
| `stream(string $rel, callable $sink): void` | decrypt chunk by chunk and call `$sink($plaintext)` |
| `get(string $rel): string` | decrypt the whole file into memory (small files: signature PNGs) |
| `toTemp(string $rel, string $suffix = '.pdf'): string` | decrypt to a temp plaintext file; **the caller must delete it** |
| `tempPath(string $suffix = ''): string` | random path in `storage/app/private/tmp/` (created `0770`) |
| `sha256(string $rel): string` | SHA-256 of the plaintext, computed while streaming (used for the read-back check) |
| `delete(string $rel): void` | delete one file |
| `deleteDir(string $rel): void` | delete a folder recursively (purge: `{envelope uuid}`; template deletion: `templates/{uuid}`) |
| `response(string $rel, string $filename, string $mime = 'application/pdf', bool $download = false): StreamedResponse` | stream the decrypted file with private/no-store headers (see [../signing/DOWNLOADS.md](../signing/DOWNLOADS.md)) |
| `bytesUsed(): int` | total ciphertext bytes under the root (admin dashboard / health) |

## Temp files
- Plaintext copies only exist in `storage/app/private/tmp/`, and only for as long as an operation needs them:
  - `addDocument` normalization;
  - `Finalizer` sources, signatures and QR code;
  - `FinalizeEnvelopeJob` drafts and sealed files;
  - template copies;
  - exports.
- Every caller deletes its temp files in a `finally` block.
- **Sweep:** `simplesign:retention`, daily at 04:10, deletes any file in `storage/app/private/tmp/` older than 24 h.

## Backups and recovery
- **Backed up:** the vault is backed up as-is (already encrypted), together with the `.env` that holds `SS_VAULT_KEY` and the DB. The three must always be restored together; see `docs/environments/BACKUP-RECOVERY.md`.
- **Restore check:** decrypt a completed envelope's sealed PDF and compare its SHA-256 with `envelopes.final_sha256`.

## Tests
- `EnvelopeFlowTest::test_vault_files_are_encrypted_at_rest`.
- Tests point `simplesign.vault.root` at a temp folder.
