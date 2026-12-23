<?php

/*
| TayonSign settings. Limits are about abuse, not quotas: there is no monthly document cap.
*/
return [
    'uploads' => [
        'max_mb' => (int) env('SS_MAX_MB', 25),
        'max_pages' => (int) env('SS_MAX_PAGES', 200),
        'max_documents' => (int) env('SS_MAX_DOCUMENTS', 5),
        'max_recipients' => (int) env('SS_MAX_RECIPIENTS', 25),
        'max_fields' => (int) env('SS_MAX_FIELDS', 500),
    ],

    // Distinct new recipient addresses a sender may email in a window (bursts, not normal use).
    'velocity' => [
        'guest' => ['hour' => (int) env('SS_GUEST_RCPT_HOUR', 20), 'day' => (int) env('SS_GUEST_RCPT_DAY', 60)],
        'user' => ['hour' => (int) env('SS_USER_RCPT_HOUR', 100), 'day' => (int) env('SS_USER_RCPT_DAY', 500)],
        'tayon' => ['hour' => (int) env('SS_TAYON_RCPT_HOUR', 300), 'day' => (int) env('SS_TAYON_RCPT_DAY', 2000)],
        // the same PDF (sha256) sent to more distinct recipients than this in 24h is held for review
        'same_document_day' => (int) env('SS_SAME_DOC_DAY', 40),
        'max_links' => 3,
        'blocked_link_hosts' => ['bit.ly', 'tinyurl.com', 't.co', 'goo.gl', 'is.gd', 'ow.ly', 'buff.ly', 'rebrand.ly', 'cutt.ly', 'shorturl.at', 'tiny.cc', 'rb.gy'],
    ],

    'envelope' => [
        'default_expiry_days' => 30,
        'max_expiry_days' => 120,
        'reminder_first_days' => 2,
        'reminder_every_days' => 3,
        'reminder_max' => 3,
    ],

    'links' => [
        'download_ttl_days' => 7,      // signed download links for participants
        'manage_ttl_days' => 7,        // magic link that lets a guest sender manage their envelopes
        'sender_cookie_days' => 30,    // how long a verified guest email is remembered in a browser
        'otp_ttl_minutes' => 10,
        'otp_max_attempts' => 5,
    ],

    // Never silent: every deletion is announced first and leaves a tombstone (hashes + audit trail).
    'retention' => [
        'draft_days' => 30,
        'closed_days' => 90,           // voided, declined, expired
        'notice_days' => 7,
        'owner_delete_grace_days' => 7,
        'export_ttl_days' => 7,
    ],

    'vault' => [
        'key' => env('SS_VAULT_KEY'),
        'root' => storage_path('app/private/vault'),
    ],

    'pdf' => [
        'qpdf' => env('SS_QPDF', '/usr/bin/qpdf'),
        'pdfinfo' => env('SS_PDFINFO', '/usr/bin/pdfinfo'),
    ],

    'seal' => [
        'dir' => env('SS_SEAL_DIR', '/etc/simplesign'),
        'python' => env('SS_PYTHON', '/opt/simplesign/pyhanko/bin/python'),
        'script' => base_path('ops/seal/seal.py'),
        'tsa_urls' => array_filter(array_map('trim', explode(',', (string) env('SS_TSA_URLS', 'http://timestamp.digicert.com,https://freetsa.org/tsr')))),
        // Tests and local dev without pyHanko: skip the cryptographic seal (the hash record still works).
        'enabled' => (bool) env('SS_SEAL_ENABLED', true),
    ],

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET_KEY'),
    ],

    // Optional: hostnames whose page views LegacyHostRedirect 301-redirects to APP_URL. Empty in prod on purpose
    // (owner's choice): the old simplesign.tayon.app is served as-is, with canonical tags on APP_URL.
    'legacy_hosts' => array_filter(array_map('trim', explode(',', (string) env('SS_LEGACY_HOSTS', '')))),
];
