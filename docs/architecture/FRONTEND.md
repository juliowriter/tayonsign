# Front end

This page covers layouts, partials, navigation (desktop and the phone drawer), theming, CSS tokens, asset cache-busting, the global JS helpers and every Alpine factory in `public/js/simplesign.js`. There is **no build step**: edit the files in `public/` and bump the asset version.

---

## Layouts (`resources/views/layouts`)

| Layout | Body classes | Used by | Structure |
|---|---|---|---|
| `app.blade.php` | `wl-dark ss-app` | Livewire default (`config/livewire.php` `layout`), dashboard, editor, show, templates, account, admin, public pages (`@extends`), verify, report, unsubscribe | Navbar (side menu) + topbar + `.ss-root` content + footer |
| `auth.blade.php` | `account-body accountbg wl-dark ss-auth` | `Auth\Login`, `Register`, `ForgotPassword`, `ResetPassword` | Top bar ("Back to TayonSign", EN/PT/ES, theme toggle) + centered card + legal links |
| `sign.blade.php` | `wl-dark ss-app ss-signbody` | `Sign\Session` | Slim top bar (brand, "Secure signing", languages, theme) + `main.ss-signmain` + footer with disclosure, terms and privacy |

Notes:
- **`app.blade.php`** has more than the main layout:
  - The **language offer** (`.ss-lang-offer`): on a public page, when the browser language differs from the page language, it links to the alternate. Dismissing it is stored in `localStorage.ssLangOffer`.
  - A flash `session('error')` alert.
  - A footer with every `Seo::PAGES` link except the legal ones, the disclaimer, the language links, and the legal plus tayon.ai terms and privacy links.
  - An inline jQuery block that runs the side menu (below).
- All three layouts include `partials/head`, `partials/theme-script` (right after `<body>`) and `partials/scripts` (before `</body>`).

### Partials

| File | Role |
|---|---|
| `layouts/partials/head.blade.php` | Meta tags. Title and description come from `Seo::meta()` on public pages, otherwise `$title · TayonSign · Tayon`. Canonical uses `Seo::canonical()`, which always points at `APP_URL`. Also: hreflang alternates, OG/Twitter tags, JSON-LD (`Seo::jsonLd`), icons and manifest. CSS order: bootstrap → icons → metisMenu → sweetalert2 → theme `app.min.css` → `app-new-layout.css` → inline `--app-*` tokens → `app-dark-theme.css` → `simplesign.css` → `@livewireStyles` → `@stack('head')` |
| `layouts/partials/navbar.blade.php` | Side menu. Items: New document, My documents, Templates (signed in), Verify, How it works, Account (signed in), then an Admin section for admins (Dashboard, Envelopes, Abuse queue, Users, Email log, System health, Promo boxes). Also the phone-only block `.ss-nav-mobile` and the footer `.ss-navbar-foot` (sidebar promo slot + "A free tool by Tayon") |
| `layouts/partials/topbar.blade.php` | Menu toggle `#toggleNavbar`, mobile brand, an "Administrator" badge (`d-none d-md-block`), language dropdown, theme toggle, a user dropdown (Account, My documents, Templates, Sign out) or Sign in + Create free account |
| `layouts/partials/theme-script.blade.php` | `wlToggleTheme()` and `wlThemeIcon()` (below) |
| `layouts/partials/scripts.blade.php` | jQuery, Bootstrap bundle, SweetAlert2, `@livewireScripts`, the global helpers (below), the flash `session('toast')`, `@stack('scripts')` |
| `partials/pdf-assets.blade.php` | `@assets`: pdf.js, `window.SS_PDF_WORKER`, `simplesign.js` (editor and signing pages) |
| `partials/start-box.blade.php` | Upload box (`ssUploader`) on the home page and use-case pages; "Start from a template" link for accounts that have templates |
| `partials/upload-progress.blade.php` | Upload list with progress and errors (Alpine `uploads`) |
| `partials/steps-nav.blade.php` | Editor wizard steps (documents → recipients → fields → send), `wire:click="goTo('…')"` |
| `partials/promo.blade.php` | Promo slot (`$promoKey` `sidebar`\|`home`): HTML mode or responsive `<picture>` from `promo.image` |
| `components/bot-protection.blade.php` | `<x-bot-protection action="…">`: honeypot input `website` plus, while `HumanCheck::required()`, the Turnstile container (`wire:ignore`, `x-data="ssTurnstile(...)"`, `.ss-turnstile-box`, `.ss-turnstile-wait`). Place it **above** the submit button |

## Navigation: desktop vs phone

- The breakpoint is **900px** (JS) and `max-width: 899px` (CSS).
- **Desktop (≥ 900px):**
  - `#toggleNavbar` toggles `collapsed-menu` / `active-menu` on `.app-navbar-container`. The state is stored in `localStorage.ssNavCollapsed`.
  - `apply()` sets `min-width` to 58px or 12rem and swaps the logo for the small icon.
- **Phone (< 900px):**
  - The menu starts collapsed. Opening it shows a fixed 272px drawer with a backdrop shadow (`simplesign.css`, "Phone side menu").
  - Tapping outside `.app-navbar-container` and `#toggleNavbar` closes it.
  - `.ss-nav-mobile` holds Create free account, Sign in, EN/PT/ES and the theme toggle.
- **Topbar under 767px:** items marked `.ss-topbar-wide` (language, theme, sign in, create account) are hidden. `.ss-topbar-narrow` shows a single outline "Sign in" button.

## Theme

- **Dark is the default.** Every layout's `<body>` has `wl-dark`. `theme-script` removes it at once when `localStorage.appTheme === 'light'`, before first paint.
- `wlToggleTheme()` toggles `wl-dark`, saves `appTheme`, updates every `.js-theme-icon` (sun for dark, moon for light) and dispatches the `window` event `theme-changed` with `{detail: {dark}}`. The Turnstile widget reads the theme when it renders.
- Theme files: `public/css/base.css` (our base layer on stock Bootstrap 4.4.1; type scale, controls, page frame), `public/css/app-new-layout.css`, `public/css/app-dark-theme.css`. The inline `--app-*` tokens in `head` match the Tayon white label.
- **Theme pitfall:** the dark theme sets `span { color: inherit }`. Error text and labels on the white PDF page need explicit colors. `simplesign.css` forces `.invalid-feedback`/`.text-danger` to `#f1646c !important` and keeps field labels and inputs dark on the always-white page.

## CSS tokens (`public/css/simplesign.css`)

The light values are defined first. `body.wl-dark` then maps them to the `--app-*` theme tokens.

| Token | Light | Dark |
|---|---|---|
| `--ss-bg` | `#f1f5fa` | `var(--app-bg)` (`#0f1220`) |
| `--ss-surface` | `#ffffff` | `var(--app-surface)` (`#171a2b`) |
| `--ss-surface-2` | `#f7f8fc` | `#1d2135` |
| `--ss-border` | `#e3e7f1` | `var(--app-border)` |
| `--ss-text` | `#303e67` | `var(--app-text)` |
| `--ss-muted` | `#6b6d75` | `var(--app-muted)` |
| `--ss-accent` / `--ss-accent-hover` | `#6366f1` / `#4f46e5` | `var(--app-accent)` / `var(--app-accent-hover)` |
| `--ss-accent-soft` | `rgba(99,102,241,.10)` | `rgba(99,102,241,.16)` |
| `--ss-success` / `--ss-danger` / `--ss-warning` | `#10b981` / `#dc2626` / `#f59e0b` | same |
| `--ss-sidebar` | `#0e021c` | `var(--app-bg)` |
| `--ss-radius` | `14px` | same |

**Always use `--ss-*` tokens**, never raw colors, except in the documented overrides on the white PDF page. Use only icons that exist in `public/plugins/mdi/css/materialdesignicons.min.css` (MDI 7.4.47) (`mdi-*` is the usual family).

The main sections of the file:
- sidebar, topbar, page frame, forms, segmented tabs, dropzone, tables, stats, hero, auth;
- public pages (`.ss-mk-*`) and promo slots;
- the `@font-face` for the signature fonts (`SS Dancing`, `SS Vibes`, `SS Caveat`, `SS Apple` → `public/fonts/signature/*.woff2`);
- start box, wizard steps, documents, recipients, field editor (`.ss-fe-*`), signing (`.ss-sign*`), modal, timeline, verify;
- the late overrides for mobile topbar, error colors, phone drawer, auth field icons (`.auth-form-icon`) and light-mode auth backing.

## Asset versioning

- CSS and `simplesign.js` URLs get `?v={{ config('app.asset_version') }}` (in `head.blade.php`, `pdf-assets`, `start-box` and `verify/show`).
- The version is defined once in `config/app.php` (`asset_version`): **bump it whenever `public/css` or `public/js` change**, then `php artisan config:clear` (deploy rebuilds the config cache).
- Without the bump, browsers and any CDN keep the old file.

## Global JS helpers (`layouts/partials/scripts.blade.php`)

| Helper | What it does |
|---|---|
| `window.ssLoadTurnstile()` | Loads `challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=__ssTsReady` once, as a memoized Promise. Turnstile is loaded only when a protected form is on the page, never on plain page views |
| `window.ssTurnstile(siteKey, action, onToken)` | Alpine factory used by `<x-bot-protection>`. It is global because **Livewire does not run inline scripts that arrive in a re-render** (for example the "Review & send" step) |
| `window.ssToast(icon, text)` | SweetAlert2 toast, top-end, 3 s |
| `Livewire.on('toast')` | Components call `$this->dispatch('toast', type: 'success', text: '…')` |
| `Livewire.hook('commit')` | "Nothing happened" safety net, described below |
| `Livewire.hook('request')` | On a network failure with no content, shows the toast "Connection problem. Check your internet connection and try again." |
| `session('toast')` | A flash toast on page load |

`ssTurnstile` handles a form submitted before the token is ready like this:

1. It adds a capture-phase `submit` listener on `window`.
2. While there is no token, it calls `preventDefault()` and `stopImmediatePropagation()`. This stops Livewire's `wire:submit` from firing.
3. It marks the submit as pending and shows `.ss-turnstile-wait` with the text "Checking that you are human… your request will be sent automatically."
4. When the Turnstile `callback` delivers the token, it calls `onToken(t)` (`$wire.set('turnstileToken', t, false)`) and then `form.requestSubmit()`.

Other callbacks:
- `expired-callback` clears the token.
- `error-callback` sets `failed` and shows the error note.
- `reset()` is called on the window event `turnstile-reset`.
- `destroy()` removes the listener.

The `commit` safety net works like this:
- It applies only to commits that called a real method, not `$set`, `$refresh` or `_finishUpload`.
- After the response, it reads `memo.errors` from the snapshot.
- After 80 ms it looks for each message in a visible element of the component.
- If a message is found off-screen, it scrolls that element into view.
- If a message is not displayed anywhere, it shows it as a 7-second error toast.

This exists because a validation error on a field the view never renders looks like a dead button.

## `public/js/simplesign.js` (Alpine factories)

| Symbol | Used in | Role |
|---|---|---|
| `PT` (private) | | Default field sizes in PDF points per type (signature 160×44, initials 64×38, date 92×20, text 170×20, checkbox 14×14, name 150×20, email 180×20, company 150×20, dropdown 140×20, radio 140×20) |
| `loadPdf(url)` (private) | | Cached `pdfjsLib.getDocument` (`isEvalSupported: false`, `enableXfa: false`, `withCredentials: true`); worker from `window.SS_PDF_WORKER` |
| `renderPages(root)` / `drawPage(canvas)` (private) | | Lazily render every `canvas[data-ss-page]` with an IntersectionObserver (600px margin); re-render on resize (250 ms debounce) |
| `window.ssUploader(opts)` | start box, editor | Queue of files uploaded **one at a time** by XHR `POST` with CSRF and `Accept: application/json`. Checks type and size on the client. 429 → "Too many uploads". It follows `res.redirect`, otherwise calls `opts.onDone(res)`. Methods: `addFiles`, `next`, `dismiss` |
| `window.ssEditor(cfg)` | editor, fields step | Field placement: `startPlacing`, `pageClick`, `dragStart` (move and resize with pointer events), `remove` (also Delete/Backspace), `duplicate`, `addChoice`/`removeChoice` (dropdown and radio), `changed` → debounced (700 ms) `flush()` → `$wire.saveFields(fields)`; flushes on `beforeunload`; helpers `signer`, `sel`, `pageFields`, `countFor`, `uuid`, `style` |
| `window.ssSigner(cfg)` | `Sign\Session` | Signing view: `isDone`, `remaining`, `nextField` (scroll and focus), `clickSig`, `toggle` (checkbox), `openPad`/`initDraw` (signature_pad), `fontFamily`, `typedPng` (typed signature to PNG), `uploadPick` and `trim` (uploaded image), `adopt` → `$wire.adopt(kind, method, data, typed, font)`, `finish` → a SweetAlert confirmation → `$wire.finish(values)` → shows errors or reloads. The Tayon SweetAlert2 build resolves `{value: true}` and has no `isConfirmed`, so both are checked |
| `window.ssVerify(cfg)` | `verify/show` | Hashes a dropped file **in the browser** (WebCrypto SHA-256) and compares it with `cfg.final`, `cfg.certificate` and `cfg.originals`. Result: `final` \| `certificate` \| `original` \| `nomatch` \| `error` |
| `window.ssCopy(text, okText)` | various | Clipboard copy followed by a toast |

## Self-hosted libraries

| Path | Library | Loaded by |
|---|---|---|
| `public/plugins/pdfjs/` | pdf.js 3.11 (`pdf.min.js`, `pdf.worker.min.js`) | `partials/pdf-assets` |
| `public/plugins/signature-pad/` | signature_pad (UMD) | `livewire/sign/session` (`@assets`) |
| `public/plugins/sweet-alert2/` | SweetAlert2 (old build, no `isConfirmed`) | `scripts.blade.php` |
| `public/plugins/apexcharts/` | ApexCharts | `livewire/admin/dashboard` |
| `public/assets/js/` | jQuery, Bootstrap 4 bundle | `scripts.blade.php` |
| `public/fonts/signature/` | Dancing Script, Great Vibes, Caveat, Homemade Apple (OFL) | `@font-face` in `simplesign.css` |

External scripts: only Cloudflare Turnstile. `public/report.blade.php` loads `api.js` directly, and every other form loads it through `ssLoadTurnstile`. Google Fonts is preconnected in `head`.
