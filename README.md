# Wergrauf — plumbing store

Русская версия: [README.ru.md](README.ru.md)

An online plumbing store for a new brand, built from scratch on a plain stack — no CMS, no frameworks and no database. Product data lives in JSON files that sync automatically with Google Sheets. The full e-commerce cycle: a catalogue of 9 categories, product pages, cart, checkout and online payment, moderated reviews, a custom admin panel, analytics and SEO. The site scores 90–100 in PageSpeed Insights on desktop and mobile.

**Live site:** https://wergrauf.ru

## Stack

`PHP` · `HTML` · `CSS` · `JavaScript` — no frameworks, CMS or database.

## Role

Sole developer, full-stack: architecture, backend, frontend, integrations, SEO and deployment.

## Architecture

A deliberately light "database-free" architecture: instead of a CMS and SQL — file storage and a Google Sheets integration as a convenient content panel.

- **Data source — Google Sheets API:** one spreadsheet, a separate sheet per category. A PHP sync script pulls the data through the API and saves it as JSON — the content manager keeps the range in a familiar spreadsheet, and the site updates with one button.
- **Image localisation:** during sync, external product photos are downloaded to the server, converted to WebP and renamed by slug. Idempotent, with a fallback on failure.
- **Override layer:** manual edits from the admin (meta tags, hidden products, ordering) are applied on top of the spreadsheet data — the spreadsheet stays the source of truth, but any field can be overridden locally.
- **Server-side rendering** of the catalogue for proper internal linking and SEO; client-side JS only handles filters and sorting.

## Key features

- **Catalogue and products:** 9 categories, one server-side template for product pages and the catalogue; product pages with a gallery, photo switching, specifications and "similar products" and "from this collection" blocks; client-side filtering by price (dual slider), model, colour and collection, plus sorting.
- **Cart, order, payment:** a client-side cart (localStorage), checkout and one-click purchase, online payment through Ozon SBP, an order status page that polls the payment, new-order notifications in Telegram through a bot.
- **Reviews:** a form with up to 4 photos and three layers of spam protection (honeypot + fill-in time check + arithmetic captcha), stored in JSON, moderated in the admin.
- **New-arrivals subscription** with a stored subscriber list viewable in the admin.

## Custom admin panel

Written entirely by hand, authentication on PHP sessions.

- A dashboard with per-category statistics.
- Manual one-click sync with Google Sheets, with a results log.
- Viewing and editing products in every category, including meta tags (title/description) for SEO.
- Adding manual products on top of synced ones and editing the home page content.
- Review moderation, subscriber list, sync log.
- Service tools: batch image optimisation, system clean-up.

## Performance (PageSpeed Insights 90–100)

- **Responsive image sizes:** for every product photo, derived sizes are generated during sync (card ~600px, thumbnail ~160px) alongside the original for the gallery — product images are 65–70% lighter, thumbnails under the main photo went from ~65 KB to ~2 KB.
- WebP everywhere — products and logos (via `<picture>` with a fallback).
- No Cumulative Layout Shift: explicit `width`/`height` on every image.
- Load prioritisation: `fetchpriority` on the main image (LCP), lazy loading for the rest, preconnect to the analytics domain, `defer` on scripts.
- Contrast, headings and fonts tuned for mobile.

## SEO

- Schema.org / JSON-LD: Product + Offer (dynamic availability and priceValidUntil), BreadcrumbList on product pages, Organization + WebSite on the home page.
- Canonical URLs, keyword-first title tags, a correct heading hierarchy, `<main>` landmarks, semantic markup.
- Auto-generated `sitemap.xml` and `robots.txt`.
- A YML feed for Yandex Direct (product campaigns, smart banners) that refreshes itself after every catalogue sync.
- Accessibility: ARIA labels, WCAG contrast, accessible navigation.

## Analytics

Full e-commerce analytics in Yandex Metrica: goals and dataLayer on key actions (add to cart, order, one-click purchase, successful payment, subscription), protection against double-firing goals, Webvisor, click map. Purchases are tracked with protection against duplicates during payment polling.

## Hosting and deployment

- **Own VPS** (Ubuntu 24.04) instead of shared hosting: Caddy + PHP 8.3-FPM, HTTPS from Let's Encrypt with auto-renewal, HTTP/2 and HTTP/3, zstd/gzip compression. The `.htaccess` rules (product URLs, error pages, caching, closed paths) were moved into the Caddy config.
- **Secrets outside the code and the web root:** API keys, tokens and password hashes are in `.env` one level above the site root (template — [`.env.example`](.env.example)), read by `source_include/env.php`. Passwords for the admin and service pages are stored only as hashes (`password_hash`).
- **Deployment — GitHub Actions** ([`.github/workflows/deploy.yml`](.github/workflows/deploy.yml)): on a push to `main` the code goes to the server with `rsync` over SSH, and the workflow checks that the site responds. The deploy key on the server is restricted with `rrsync` — write access to the site folder only, no shell. Store data (orders, catalogue, product photos, promos, reviews, redirect links) is never touched by a deploy — it lives only on the server.
- **Backups:** a nightly archive of site data and server configuration with checksums.
- **Warehouse stock:** every 5 minutes a CLI script ([`cron/stock_sync.php`](cron/stock_sync.php)) pulls stock levels from the warehouse system's API and applies them as a separate layer over the spreadsheet data — with protection against failures (unavailability, an empty reply, a mass zeroing — nothing changes) and a status in the admin.
- **Admin:** passwords only as hashes, login attempts limited per IP, changing the login/password and the service-page password from the interface.
- Storage is still file-based: JSON in `data/` (closed to the web), no database.

## What makes it interesting

- No dependence on heavy infrastructure: no CMS, no SQL, no framework — and still a full store with payments, analytics and an admin panel.
- Google Sheets as the content backend — a non-trivial integration that is convenient for the client.
- Performance as a conscious priority: image optimisation is built into the data pipeline, not bolted on afterwards.
- The full cycle by one person: architecture, backend, frontend, integrations, SEO, moving to an own server, CI/CD and support.

## Author

**Ivan Safronov** — web developer.
Other online stores: [ivansafronov.site/en/shop/](https://ivansafronov.site/en/shop/)
Portfolio and contacts: [ivansafronov.site/en/](https://ivansafronov.site/en/)
