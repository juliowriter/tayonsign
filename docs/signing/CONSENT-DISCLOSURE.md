# Consent and the E-Sign Disclosure

How the ESIGN/UETA consumer disclosure is written, versioned and recorded, and where signers can ask for paper or decline. Read this before you edit `resources/disclosures/*.md` or the consent step.

---

## Source files
| File | Locale |
|------|--------|
| `resources/disclosures/en.md` | English (also the fallback) |
| `resources/disclosures/pt_BR.md` | Portuguese (Brazil) |
| `resources/disclosures/es.md` | Spanish |

The first line (`# …`) is the title. Every file has the same sections:
- Scope
- Paper copies
- Your right to sign on paper and to withdraw consent
- Updating your contact information
- What you need (hardware/software)
- Your copy
- Your agreement

The public page shows the same text (`Seo` page `disclosure`: `/esign-disclosure`, `/pt-br/divulgacao-assinatura-eletronica`, `/es/divulgacion-firma-electronica`).

## Versioning (`App\Models\Disclosure`)
- `Disclosure::current(?string $locale)`:
  1. Reads `resources/disclosures/{locale}.md`, falling back to `en` when the file is missing.
  2. Hashes the file content (sha256).
  3. If the latest row for that locale has the same hash, returns it.
  4. Otherwise inserts a new row with `version` = previous + 1, the title (first line without `#`), the full `body`, the `sha256` and `published_at`.
- So **editing a disclosure file publishes a new version automatically**, the first time anyone needs it. You don't need to run a migration or command.
- Table `disclosures`: `id, locale, version, title, body (longtext), sha256, published_at`, unique (`locale`, `version`). Old versions are never changed or deleted.
- `html()` renders the markdown with `Str::markdown` (`html_input: strip`, unsafe links disallowed) and turns `<h1>` into `<h2>`.

## What is recorded at consent
- **Recipient columns:** `consented_at` and `disclosure_id`, which points at the exact version shown.
- **Audit event `consent_given`** (actor: the recipient). The payload has:
  - `disclosure_id`, `disclosure_version`, `locale`, `disclosure_sha256`;
  - `statement`: the checkbox text, in the envelope's locale.
- **The certificate** shows "Agreed to electronic records: {time} (disclosure #id)" for each signer.
- Signing is impossible without consent: `adopt()` and `finishSigning()` both require `consented_at`.

## Paper copy, declining, withdrawing consent
- On the consent and signing steps, "Decline to sign, or ask for a paper copy" explains that the signer can contact the sender (name and owner email are shown) to get paper or sign on paper. The signer can also decline online.
- Declining needs a reason. It closes the whole envelope (`declined`) and notifies everyone.
- After signing, consent cannot be withdrawn for that signature. The disclosure tells signers to contact the sender.
- Withdrawing consent is done by declining (`declined` event); there is no separate `consent_withdrawn` event.

## Rules for editing the disclosure
- Keep the 3 locale files equivalent in meaning. Each one is versioned separately.
- Never edit `disclosures` rows. Change the `.md` file, and the next consent creates a new version.
- The text is legal copy: have a lawyer review yours.
- The signer sees the disclosure in the **envelope's** locale (`envelopes.locale`, set from the sender's locale at creation), not in the language the signer picked in the page header.
