# PAdES sealing, keys and certificates

How completed PDFs are sealed (PAdES B-T, a document-seal certificate plus an RFC 3161 timestamp), where the keys live, and how to create, rotate or reissue certificates. Never print or copy the contents of a private key into docs, logs or chat.

---

## Components
| Piece | Path | Role |
|-------|------|------|
| `App\Services\Sealer` | `app/Services/Sealer.php` | PHP wrapper: `enabled()`, `seal($in, $out, $reason)`, `validate($file)`, `caCertificatePath()` |
| `ops/seal/seal.py` | runs in the pyHanko venv | `sign` and `validate` subcommands; prints one JSON object |
| pyHanko venv | `/opt/simplesign/pyhanko` (`SS_PYTHON` = `/opt/simplesign/pyhanko/bin/python`) | `pyhanko[opentype,image-support]` + `pyhanko-cli` |
| Key directory | `SS_SEAL_DIR`: `/etc/simplesign` on prod, `/etc/simplesign/dev` on dev | `seal-key.pem`, `seal-cert.pem`, `ca-cert.pem`, legacy certificates |
| `ops/seal/init-ca.sh` | run once per environment as root | creates a CA + seal certificate |

### Config (`config/simplesign.php` → `seal`)
| Key | Env | Default |
|-----|-----|---------|
| `dir` | `SS_SEAL_DIR` | `/etc/simplesign` |
| `python` | `SS_PYTHON` | `/opt/simplesign/pyhanko/bin/python` |
| `script` | — | `base_path('ops/seal/seal.py')` |
| `tsa_urls` | `SS_TSA_URLS` (comma-separated) | `http://timestamp.digicert.com,https://freetsa.org/tsr` |
| `enabled` | `SS_SEAL_ENABLED` | `true` (tests set it to false, except `SealingTest`) |

## Sealer
- **`seal()`** runs `python seal.py sign IN OUT --dir DIR --reason REASON --tsa URL1 --tsa URL2…` with a 120 s timeout.
  - It succeeds only when the JSON has `ok: true` and the output file exists.
  - Otherwise it throws `RuntimeException('Sealing failed: <error> <tsa_errors> <stderr>')`, capped at 800 characters.
  - When sealing is disabled, it copies the file and returns `{ok: false, signed: false, disabled: true}`.
- **`validate()`** runs `seal.py validate FILE --dir DIR` with a 60 s timeout. It returns the JSON, or `null` when sealing is disabled.
- **`caCertificatePath()`** returns `{dir}/ca-cert.pem`.

## seal.py
```
seal.py sign     <in.pdf> <out.pdf> --dir DIR --tsa URL [--tsa URL2 …] [--reason ..] [--location ..] [--name ..] [--contact ..]
seal.py validate <in.pdf> --dir DIR
```
- **Defaults:**
  - `--reason` "Sealed by TayonSign: document integrity and completion record"
  - `--location sign.tayon.app`
  - `--name TayonSign`
  - `--contact sign-notifications@tayon.app`
- **`sign`:**
  - Loads `seal-key.pem` and `seal-cert.pem`, with chain `ca-cert.pem` and no passphrase.
  - Signature field `SimpleSignSeal`, sha256, subfilter PADES, incremental write (`strict=False`).
  - Tries each `--tsa` in order with a 20 s timeout. Each failure is added to `tsa_errors` before the next TSA is tried.
  - **No TSA answering means failure**, exit code 2: `{"ok": false, "error": "no time-stamping authority answered", "tsa_errors": [...]}`. There is never a silent B-B seal without a timestamp.
  - Writes `out.pdf.part`, then renames it.
- **Summary** (returned by `sign` and `validate`):
  - **Trust roots:** the system trust store, used for the TSA chain, plus **every `ca-cert*.pem`** in DIR, the current one and the legacy ones.
  - **Settings:** `allow_fetching=True`, revocation `soft-fail`.
  - **Output fields:**
    - `ok`: intact AND valid AND the signature covers the entire file;
    - `entire_file, signed, intact, valid, trusted, coverage, modification_level`;
    - `signer_subject, signer_sha256`: the seal certificate's fingerprint;
    - `signing_time, timestamp, timestamp_valid, timestamp_tsa, signature_count`.
  - `sign` also adds `tsa_url` and `tsa_errors`.
  - One appended byte makes `ok` false, because the file is no longer entirely covered (`SealingTest`).

Validate by hand:
```bash
/opt/simplesign/pyhanko/bin/python ops/seal/seal.py validate file.pdf --dir /etc/simplesign        # prod
/opt/simplesign/pyhanko/bin/python ops/seal/seal.py validate file.pdf --dir /etc/simplesign/dev    # dev
```

## Key directory layout
| File | Owner / mode | Notes |
|------|--------------|-------|
| `seal-key.pem` | `root:nginx 640` | RSA 3072 seal private key (read by php-fpm and the queue worker as nginx) |
| `seal-cert.pem` | `root:nginx 644` | "TayonSign Document Seal", `emailAddress=sign-notifications@tayon.app`, 10 years; KU digitalSignature + nonRepudiation; EKU Microsoft document signing (1.3.6.1.4.1.311.10.3.12), Adobe authentic documents (1.2.840.113583.1.1.5), emailProtection |
| `ca-cert.pem` | `root:nginx 644` | "TayonSign Document Sealing Root CA", RSA 4096, 20 years, `pathlen:0` |
| `ca-cert-legacy-N.pem`, `seal-cert-legacy-N.pem` | `root:nginx 644` | earlier CAs and seals. They keep older sealed PDFs validating and are part of the `/trust` download |
| `ca-cert.srl` | `root 600` | OpenSSL serial file |
| `ca-key.pem` | — | **Must not stay on prod.** On dev, the dev CA key stays in `/etc/simplesign/dev` |
| Directory | `root:nginx 750` | — |

Keep the production CA private key offline, never on the production server.

## Create keys for a new environment
```bash
SEAL_ORG="Your Company" SEAL_CONTACT="sign@example.com" ops/seal/init-ca.sh /etc/simplesign "Your Company"   # DIR, LABEL (CN prefix)
```
- Refuses to run if `seal-key.pem` already exists.
- Creates the CA and seal certificate and sets the owners and modes.
- Prints the seal certificate's subject and SHA-256 fingerprint.
- **On prod, move `ca-key.pem` off the server immediately.** It is only needed to issue a new seal certificate.

## Reissue only the seal certificate (same CA)
Use this when the seal key is lost or compromised, or the seal subject changes (for example the contact email). Existing documents stay valid and the trust bundle does not change.
1. **On the target server, in the key directory:**
   1. Create a new key and CSR: `openssl req -newkey rsa:3072 -sha256 -nodes -keyout seal-key.new -out seal.csr -subj "<subject of the current seal-cert.pem>"`.
   2. Write `seal.ext` with the same extensions as `init-ca.sh`: basicConstraints CA:FALSE, keyUsage, the EKUs, subject/authority key id.
2. **Sign the CSR where the CA key is**, on an offline machine: copy `seal.csr` and `seal.ext` there, sign, and copy only the certificate back. The CA key never returns to the server.
   ```bash
   openssl x509 -req -in seal.csr -CA ca-cert.pem -CAkey <ca-key> -CAcreateserial -days 3650 -sha256 -extfile seal.ext -out seal-cert.new
   openssl verify -CAfile ca-cert.pem seal-cert.new
   ```
3. **Install the new pair:**
   1. Shred the old `seal-key.pem`.
   2. Move `seal-key.new` → `seal-key.pem` and `seal-cert.new` → `seal-cert.pem` (use `/bin/mv -f`).
   3. Remove the CSR and the ext file.
   4. `chown root:nginx`, then `640` for the key and `644` for the certificate.
4. **Test:**
   - Dev: `php artisan test --filter=SealingTest`.
   - Prod: seal and validate a test PDF as user nginx.

## Rotate the whole CA (new name or CA compromise)
Use this when the CA itself changes.
1. **Archive the old certificates and destroy the old keys:**
   1. Find the next free N.
   2. `ca-cert.pem` → `ca-cert-legacy-N.pem`, `seal-cert.pem` → `seal-cert-legacy-N.pem`.
   3. `shred -u seal-key.pem` (and `ca-key.pem` if it is present); `rm ca-cert.srl`.
2. **Create the new pair:** run `init-ca.sh DIR LABEL`.
3. **Fix the legacy files:** `chown root:nginx` and mode `644`.
4. **On prod:** move the new `ca-key.pem` off the server, to offline storage.

Older documents keep validating because `seal.py` trusts every `ca-cert*.pem`, and `/trust/simplesign-ca.pem` serves all of them.

## Trust download (`/trust/simplesign-ca.pem`, route `trust.ca`)
- `VerifyController::caCertificate` concatenates every readable `ca-cert*.pem` in the seal directory: the current `ca-cert.pem` first, then the legacy ones in name order.
- It serves them as `application/x-pem-file` with `Content-Disposition: attachment; filename="tayonsign-ca.pem"`, or returns 404 when it finds none.
- PDF readers show the seal as "unknown" or untrusted until the user trusts this CA.
- **Upgrade path:** replace `seal-key.pem`/`seal-cert.pem` with an Adobe AATL document-signing certificate. Adobe Reader then shows a green check; no code changes.

## Time-stamping authorities
| Order | URL | Notes |
|-------|-----|-------|
| 1 | `http://timestamp.digicert.com` | `seal_info.timestamp_tsa` then names DigiCert |
| 2 | `https://freetsa.org/tsr` | fallback |

Add another TSA with `SS_TSA_URLS`, then `php artisan config:cache` on prod (a deploy does this). The server needs outbound HTTP/HTTPS to these hosts.
