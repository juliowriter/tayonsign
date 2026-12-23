# Architecture

How TayonSign is built: the stack, where each class lives, every HTTP route and rate limiter, the middleware chain, and the front end (layouts, theme, CSS tokens, JS helpers).

## Documents

| Document | Description |
|----------|-------------|
| [ABOUT.md](ABOUT.md) | What the app is, stack table, main flows (upload → send → sign → seal → verify) traced through classes, directory map with every controller, job, Livewire component, model, service and support class, and the container bindings (Tayon fakes) |
| [ROUTES.md](ROUTES.md) | Every route in `routes/web.php` (method, URI, name, handler, middleware), the generated `Seo::PAGES` routes, framework routes, the named rate limiters with exact limits, and the in-component RateLimiter keys |
| [MIDDLEWARE.md](MIDDLEWARE.md) | `bootstrap/app.php` registration and order: LegacyHostRedirect (global), EnsureGuestToken, SetLocale, EnsureNotBlocked, SeoHeaders, SecurityHeaders, AdminOnly, and the headers each one sets |
| [FRONTEND.md](FRONTEND.md) | Layouts (app/auth/sign), partials, desktop navbar vs the phone drawer (900px), dark-default theme and `wlToggleTheme`, `--ss-*` tokens, asset version (`config('app.asset_version')`), global helpers (`ssTurnstile` submit gate, `ssToast`, Livewire commit/request hooks), every `simplesign.js` factory, self-hosted libraries |

## Quick Reference
- No JS build step: edit `public/css/simplesign.css` / `public/js/simplesign.js`, then bump `asset_version` in `config/app.php`.
- `{envelope}` and `{template}` bind by `uuid`. Non-owners and non-admins always get **404**.
- Rate limiters: `uploads` 60/min, `files` 240/min, `sign` 120/min, `verify` 30/min + 1000/day, `public-forms` 10/min + 60/h, `tayon-connect` 30/min (all in `AppServiceProvider`).
- `TayonSign` and `EmailValidator` are bound to fakes when `TAYON_SIGN_FAKE` / `TAYON_VALIDATE_EMAIL_FAKE` are true.
- Signed URLs include the host: a link issued on one domain fails on another.
