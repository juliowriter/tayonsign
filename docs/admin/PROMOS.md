# Promo boxes

The two Tayon promotion slots (sidebar and home page): their definition in `App\Support\Promo`, storage in `promo_slots`, the admin editor at `/admin/promos`, image storage/serving and the display rules.

---

## Slots (`App\Support\Promo::SLOTS`)

| Key | Where it renders | Breakpoints (media, recommended size) |
|---|---|---|
| `sidebar` | Sidebar foot, above "A free tool by Tayon" (`layouts/partials/navbar.blade.php`) | `desktop` — no media, 360×240 |
| `home` | Home page, below "No account needed" (`marketing/partials/home-content.blade.php`) | `lg` `(min-width: 1200px)` 720×360 · `md` `(min-width: 576px)` 1600×400 · `sm` no media 1080×540 |

`Promo::LOCALES = ['en', 'pt_BR', 'es']`. `Promo::link($slot, $locale)` = `Seo::tayonUrl('', $locale)` + `?utm_source=simplesign&utm_medium=‹slot›&utm_campaign=promo`. `Promo::defaultHtml($slot)` returns per-locale default HTML using the `.ss-promo-*` classes in `public/css/simplesign.css`.

## Table `promo_slots`

| Column | Type | Notes |
|---|---|---|
| `key` | varchar(32) unique | `sidebar` \| `home` |
| `mode` | varchar(8) | `off` \| `html` \| `image` (DB default `html`) |
| `html` | json | locale → HTML |
| `images` | json | breakpoint → `{file, w, h}` |
| `link_url` | varchar(500) null | image mode link |
| `alt` | json | locale → alt text |
| `updated_by` | fk users, null on delete | |

Model `App\Models\PromoSlot`: casts `html`/`images`/`alt` to arrays; `forKey($key)` caches the row forever in `promo:{key}` (cleared on save/delete), so page views do not query; `localizedHtml()` / `localizedAlt()` fall back to English when the current locale is empty; `sources()` returns uploaded images in breakpoint order with their media query; `isVisible()` = html mode with non-empty HTML, or image mode with at least one image.

## Display (`resources/views/partials/promo.blade.php`)

`@include('partials.promo', ['promoKey' => 'sidebar'|'home'])` (the admin preview passes an unsaved `$promo`). Renders nothing unless `isVisible()`.

- **html:** `<aside class="ss-promo ss-promo--‹key›">` with the raw HTML (`{!! !!}` — admins are trusted; content is unescaped). The home slot in html mode also gets `ss-card ss-card--tight`.
- **image:** `<picture>` with a `<source media=…>` per breakpoint that has a media query (only when more than one image exists) and an `<img>` fallback = the first uploaded image, `loading="lazy"`, width/height set, alt = localized alt or "Tayon"; wrapped in a link (new tab, `rel=noopener`) when `link_url` is set. Sizes without their own image use the next uploaded one, so one image works everywhere.

## Image storage and route

- Files are stored in `storage/app/private/promos/‹sha1 of file›.‹jpg|png|webp|gif›` (content-addressed; never in the vault, never synced by deploy).
- Served by the closure route `GET /promo/{file}` (name `promo.image`, pattern `[a-f0-9]{40}\.(jpg|png|webp|gif)`), 404 if missing, `Cache-Control: public, max-age=31536000, immutable`.
- Included in backups only if `storage/app/private/` is backed up (it is: the whole folder is the vault snapshot).

## Admin editor — `Admin\Promos` (`/admin/promos`)

State: `$form[key] = {mode, html[locale], link_url, alt[locale]}`, `$uploads[key][bp]` (Livewire temporary uploads), `$tab[key]` (open locale tab). `mount()` creates missing slots with `firstOrCreate` (mode `off`).

| Method | Effect |
|---|---|
| `$set('form.key.mode', m)` | Choose Off / HTML / Image |
| `restoreDefault($key)` | (confirm) Fill all locales with `Promo::defaultHtml`, mode `html` (not saved until Save) |
| `save($key)` | Validates: mode `off|html|image`; html ≤20,000 chars; `link_url` http(s) URL ≤500; alt ≤200; uploads image jpg/jpeg/png/webp/gif ≤1 MB. Stores each upload by SHA-1, records size, deletes the replaced file if no slot still uses it. Image mode without any image → error "Upload at least one image, or pick another mode." Saves (trims values, `updated_by`), logs `promo.update`, flashes "Saved" |
| `removeImage($key, $bp)` | (confirm) Removes one breakpoint image; image mode with no images left → mode `off`; deletes the file if unused; logs `promo.remove_image` |
| `preview($key)` | Builds an unsaved `PromoSlot` from the form and the open locale tab for the live preview |

## Tests (`tests/Feature/PromoTest.php`)

Default promos show in sidebar and home in every locale; `off` hides the box; image mode renders `<picture>` and the file is served; the page is admin-only and saves; an admin can upload an image; legal links follow the locale.
