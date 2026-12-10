# Changelog

All notable changes to `geoto/laravel` are documented here.
This project follows [Semantic Versioning](https://semver.org).

## 1.0.0 — 2026-12-10

First release.

- Client and `Geoto` facade for the whole Geoto API: address lookup
  (`address`, `find`, `exists`), details, autocomplete, reverse geocoding,
  nearby, distance, batch (any size, sent in chunks of 100) and the change
  feed (lazily paginated).
- `DutchAddress` validation rule (nl/en messages, fail-open by default,
  `strict()` to fail when Geoto cannot answer).
- Webhooks: management via `Geoto::webhooks()`, receiver with signature
  middleware, `Route::geotoWebhooks()` and events.
- Lookup cache per API key, typed exceptions per status, retries on 5xx and
  connection errors.
- Supports PHP 8.3+ with Laravel 12 and 13.
- MIT licence.
