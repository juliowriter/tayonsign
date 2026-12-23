# Testing

This page explains how the test suite runs (sqlite in memory, fakes for every external service), what each test file covers, and how to write a new test that matches the existing patterns.

---

## Running

```bash
php artisan test                    # whole suite
php artisan test --filter=SeoTest   # one class or method
chown -R nginx:nginx storage bootstrap/cache   # only if you ran the tests as root
```

The suite has 81 tests, and all must pass before a deploy. `SealingTest` is skipped where pyHanko or the dev seal keys are missing.

## Environment (`phpunit.xml`)

| Variable | Test value | Effect |
|---|---|---|
| `DB_CONNECTION` / `DB_DATABASE` | `sqlite` / `:memory:` | Fresh DB per test class with `RefreshDatabase`; the MariaDB triggers on `audit_events` are not created on sqlite (the model guard is still tested) |
| `CACHE_STORE`, `SESSION_DRIVER` | `array` | |
| `QUEUE_CONNECTION` | `sync` | Jobs (`SendMailJob`, `FinalizeEnvelopeJob`) run inline, so a test sees the completed envelope right away |
| `MAIL_MAILER` | `array` | (Rexset is HTTP: fake it with `Http::fake`) |
| `TAYON_SIGN_FAKE` | `true` | `FakeTayonSign` (demo contacts and PDF) |
| `TAYON_VALIDATE_EMAIL_FAKE` | `true` | `FakeEmailValidator` (disposable and typo domains → bad, with a suggestion) |
| `TURNSTILE_SITE_KEY` / `SECRET_KEY` | empty | Turnstile disabled (always passes) unless a test sets the config |
| `REXSET_EMAIL_API_KEY` | `test-key` | |
| `SS_VAULT_KEY` | fixed test key | Vault works and encrypts for real |
| `SS_SEAL_ENABLED` | `false` | Finalization skips pyHanko (hashes and certificate still built) |
| `APP_INDEXABLE` | `true` | So the SEO tests see indexable public pages |

`tests/TestCase.php` sets a browser-like `User-Agent` and `Accept-Language` on every request in `setUp()`, because guest uploads refuse script-like requests (`HumanCheck::looksScripted`). Override with `withHeaders(['User-Agent' => 'curl/8.5.0'])` to test the refusal. `tests/Unit` is empty. `database/factories/UserFactory.php` is the only factory.

## Common patterns

```php
use RefreshDatabase;
config(['simplesign.vault.root' => sys_get_temp_dir().'/ss-x-'.Str::random(6)]); // isolated vault, rm -rf in tearDown
Http::fake(['send.rexset.com/*' => Http::response(['success' => true], 200)]);    // Rexset
Visitor::setGuestToken($guest = (string) Str::uuid());                            // act as a guest
$this->withUnencryptedCookie(Visitor::COOKIE, $guest)->post('/envelopes', [...]); // HTTP as that guest
Livewire::withCookies([Visitor::COOKIE => $g])->test(Editor::class, ['envelope' => $e]);
EnvelopeFlowTest::pdf(2);   // real 2-page PDF built with TCPDF
```

- `EnvelopeFlowTest::sendEnvelope($routing, $message, $signers)` runs upload → recipients → fields → guest code → send, and returns the envelope.
- `delivered(EmailLog $log)` returns the body actually sent to Rexset (from `Http::recorded()`, matched on `to` + `subject`). Use it for codes and links: once delivered, `email_log.html` is redacted.
- `tokenFromInvite($email)` pulls the `/s/{48 chars}` token out of the last delivered invite or reminder email.
- `sign($email)` runs consent → adopt → finish.
- Check which emails were queued with `EmailLog::where('to_email', …)->where('type', …)`; read their content with `delivered()` (or `Http::recorded()`), not from `email_log.html`.
- Call `Visitor::reset()` in `tearDown` when the test sets a guest token.

## Test files

| File | Tests | Covers |
|---|---|---|
| `Feature/EnvelopeFlowTest.php` | `test_full_sequential_flow_completes_and_verifies` | Upload, recipients, fields, guest code, send. Sequential invites, cc notice, manage link, completion, final and certificate hashes match the vault, completed emails and participant download, audit chain ok, verify page (masked emails, unknown ID → 404), owner vs stranger 404 |
| | `test_parallel_invites_everyone_at_once` | Parallel routing invites all signers |
| | `test_required_fields_and_consent_are_enforced` | No adopt before consent; required fields block finish |
| | `test_decline_closes_the_envelope` | Decline → `declined`, sender email, decline page |
| | `test_void_invalidates_links` | Void clears tokens and emails the signers |
| | `test_reminder_replaces_the_link` | `Lifecycle::sendReminders` issues a new token and kills the old one |
| | `test_phishing_like_message_is_held_for_review` | `AbuseGuard` → `held`, no invites, `held` email to the sender |
| | `test_disposable_and_typo_addresses_are_rejected` | Validator errors and the did-you-mean suggestion on recipients |
| | `test_non_pdf_upload_is_rejected` | 422 `{ok:false}`, no envelope |
| | `test_audit_events_are_append_only` | Model refuses update and delete |
| | `test_tampering_is_detected_by_the_chain` | `AuditLog::verify` reports `broken_at` |
| | `test_draft_retention_notices_then_purges_and_keeps_tombstone` | Notice first, purge later, vault dir gone, chain and hashes kept |
| | `test_owner_deletion_of_completed_document_gives_grace_period` | `purge_after` in the future, participants notified, verify still works |
| | `test_guest_email_magic_link_gives_access_from_another_browser` | `/sender/magic` sets `ss_sender` and grants access |
| | `test_registering_claims_guest_envelopes` | `GuestClaim` on sign-up |
| | `test_vault_files_are_encrypted_at_rest` | Vault files are not plaintext PDFs |
| | `test_email_log_keeps_no_working_links_or_codes` | Delivered invite keeps no `/s/` token, sender code body dropped, raw column encrypted; owner's mail not "via TayonSign", signer's is |
| | `test_guest_upload_from_a_script_is_refused` | `curl` User-Agent → 403, no envelope |
| | `test_audit_json_stays_downloadable_after_purge` | Owner audit JSON 200 after purge (chain ok), signed PDF 410 |
| | `test_unsubscribe_can_be_undone` | Opt-out, page offers "Receive them again", `undo=1` removes the suppression |
| | `test_closed_envelope_retention_counts_from_closing_not_later_saves` | Void sets `closed_at`; retention notices from `closed_at` even right after a save |
| `Feature/AccountSecurityTest.php` | `test_email_change_needs_the_code_sent_to_the_new_address` | New email pending until the code; wrong code refused; right code changes it |
| | `test_password_reset_email_is_queued_and_logged_without_its_link` | `password_reset` row sent, real email has the link, the log copy does not |
| `Feature/TayonLaunchTest.php` | 11 tests | Tayon launch against `FakeTayonLaunch`: create + connect, linked user and token update, confirm once by password and by email link (same session only), cancel, used/malformed code page, null key, logout of another user, blocked/admin refused, pasted key keeps the automatic one. See [../tayon-integration/LAUNCH.md](../tayon-integration/LAUNCH.md) |
| `Feature/TranslationsTest.php` | `test_every_string_is_translated` | Every literal `__()` key exists in `lang/pt_BR.json` and `lang/es.json` |
| `Feature/SenderSignsTest.php` | `test_sender_who_is_a_signer_can_sign_from_the_dashboard_when_it_is_their_turn` | `Show::signNow` for a sender who is also a signer |
| `Feature/TemplatesAndTayonTest.php` | `test_save_and_use_a_template` | Save an envelope as a template and use it with role assignments (accounts only) |
| | `test_tayon_panel_connects_picks_contacts_and_imports_a_pdf` | `TayonPanel` against `FakeTayonSign` |
| `Feature/HumanCheckTest.php` | `test_turnstile_runs_once_per_session_and_the_widget_then_disappears` | No token → error, token → one Cloudflare call, widget gone, no second check in the session |
| `Feature/AdminTest.php` | `test_admin_pages_render_for_admins_only` | Every admin page: 404 for users, 200 for admins |
| | `test_break_glass_requires_a_reason_and_is_logged` | 422 without a grant or with `?reason=`; short reason refused; one-time grant serves the file once, reason not in the URL, logged twice |
| | `test_clearing_a_block_unblocks_the_account_and_retries_are_logged` | `flagSender('none')` after `blocked` reactivates the account; `Emails::retry` writes `email.retry` |
| `Feature/PromoTest.php` | 6 tests | Default promos in sidebar and home in every locale, off mode, image mode (`<picture>` + `/promo/{file}`), admin-only page saves, image upload, legal links follow the locale |
| `Feature/SeoTest.php` | `test_marketing_page_is_indexable_and_localized` (data provider: every page × locale), `test_marketing_url_sets_session_locale`, `test_private_pages_are_noindex`, `test_nothing_is_indexable_when_disabled`, `test_sitemap_lists_every_page_and_locale`, `test_llms_files`, `test_locale_switch_from_marketing_page_goes_to_alternate`, `test_marketing_copy_has_the_same_shape_in_every_locale` | SEO and i18n |
| `Feature/DocsNotPublicTest.php` | `test_docs_and_repo_files_are_not_served` | `public/docs` does not exist (nor as a symlink); `/docs`, `/docs/…md` and other repo files return 404 |
| `Feature/TrustedProxyTest.php` | 3 tests | A direct request cannot fake its IP or host; behind Cloudflare the real visitor IP is used; `TRUSTED_PROXIES` replaces the default |
| `Feature/LegacyHostTest.php` | `test_old_and_alternate_hosts_are_served_without_redirect_but_canonical_points_to_app_url`, `test_optional_redirect_when_a_legacy_host_is_configured` | Other hosts serve 200 with canonical/hreflang/sitemap on `APP_URL`; with `legacy_hosts` set: 301, but signed URLs and other hosts are not redirected |
| `Feature/SealingTest.php` | `test_seal_and_validate` | Real pyHanko + TSA with `/etc/simplesign/dev` keys; appending one byte makes validation fail. **Needs network** (TSA) |

## Adding a test

1. Put it in `tests/Feature` with `use RefreshDatabase;` (most pages touch `promo_slots` through the layout, so even "static" page tests need the DB).
2. Point the vault at a temp dir and `Http::fake()` any outbound call (Rexset, Cloudflare). Never hit real services, except in `SealingTest`.
3. Reuse `EnvelopeFlowTest::pdf()` and the flow helpers instead of hand-building rows.
4. Check ownership with a second guest token: expect **404**.
5. Run the full suite and fix the ownership of `storage/` afterwards.
