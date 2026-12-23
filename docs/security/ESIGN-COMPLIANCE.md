# ESIGN / UETA compliance

How each legal requirement for electronic signatures (US ESIGN Act and UETA) maps to code, and what TayonSign does and does not prove. Reference this before changing the signing flow, the consent step, the disclosure, emails with documents, or legal copy.

---

## Requirement mapping

| Requirement | Where it is met |
|---|---|
| **Intent to sign** | Signer adopts a signature with an explicit "Adopt and sign" statement, then confirms the Finish dialog ("By clicking Finish I am signing … electronically"). `Sign\Session` + `ssSigner.finish` in `public/js/simplesign.js`; recorded in the `signed` audit event payload |
| **Consent to do business electronically** | Consent step before any field is shown (`EnvelopeService::consent`), audit `consent_given` with the disclosure version and its SHA-256 |
| **Consumer disclosure** (ESIGN §101(c)) | `resources/disclosures/{en,pt_BR,es}.md`, auto-versioned in `disclosures` by `Disclosure::current()` (sha256 of the text); shown before signing; scope, paper copy, withdrawal, hardware/software, contact update. Also published as the public page `seo.disclosure` |
| **Right to decline / paper copy** | "Decline to sign" available on the same page (`resources/views/livewire/sign/partials/decline.blade.php`), reason emailed to all parties, audit `declined` |
| **Association of signature with record** | Signature images stamped on the exact pages (`Finalizer`); the PAdES seal covers the whole file; document hashes recorded in `document_viewed` and `signed` events |
| **Retention and accurate reproduction** | Sealed PDF + Certificate of Completion sent as links to every participant, downloadable, exportable (Account → Export everything); never deleted silently (notices + tombstone, see [../envelopes/INDEX.md](../envelopes/INDEX.md)) |
| **Attribution** | Personal email link (+ optional email access code), IP, user agent, UTC timestamps with microseconds, hash-chained audit trail, Certificate of Completion, RFC 3161 TSA time |
| **Integrity** | SHA-256 of original, final and certificate; PAdES seal; public `/verify/{ID}` page with in-browser hash check |

Details of the evidence pieces: [../evidence/AUDIT-TRAIL.md](../evidence/AUDIT-TRAIL.md), [../evidence/SEALING.md](../evidence/SEALING.md). The signer flow itself: [../signing/INDEX.md](../signing/INDEX.md).

## What the service proves
- **Control of an email address** at signing time (link sent to it; with `email_otp`, also a code sent to it).
- **Integrity:** the signed PDF has not changed since it was sealed (seal + hashes), and the audit trail has not been rewritten (hash chain, DB triggers, daily checkpoints kept in backups).
- **Time:** when each step happened (server UTC via chrony) and an independent TSA timestamp on the sealed PDF.
- **Process:** disclosure version shown, consent, intent, the document hash that was viewed and signed.

## What it does not prove (stated in Service Terms and on the send screen)
- Identity beyond control of the email address (no ID document or KBA checks).
- That a particular document is enforceable; some documents need notarization, witnesses or wet ink (deeds, wills, some real-estate and family-law documents; see the real-estate use-case page).
- It is not legal advice and not a notarization. Footer and send-screen disclaimer: "not a substitute for notarization or legal advice".

## Positioning rule
Copy says "legally recognized electronic signatures for everyday business documents". Never claim every document is automatically enforceable. Legal copy (Service Terms, disclosure) should be reviewed by a lawyer before changes are presented as final.

## Changing the disclosure
Edit `resources/disclosures/{locale}.md` in all three locales. `Disclosure::current()` creates a new version automatically (new sha256); consents already given keep pointing to the version they saw (`recipients.disclosure_id` / `consent_given` payload).
