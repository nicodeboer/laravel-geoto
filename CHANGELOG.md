# Changelog

## Unreleased

- Moved to its own repository, nicodeboer/laravel-geoto (from the Geoto monorepo).
- MIT licence as a top-level `LICENSE` file; GitHub Actions test matrix; `.gitattributes` keeps tests out of the dist archive.

## 1.0.0 — 2026-12-10

- First release: address lookup, details, autocomplete, reverse geocoding,
  nearby, distance, batch (auto-chunked), change feed (lazy pagination) and
  webhook management.
- `DutchAddress` validation rule (nl/en messages, fail-open by default).
- Webhook receiver: signature middleware, `Route::geotoWebhooks()` and events.
- Lookup cache per API key, typed exceptions, retries on 5xx/connection errors.
- Supports PHP 8.3+ with Laravel 12 and 13. PHP 8.2 and Laravel 11 are not
  supported: neither receives security fixes any more, and Composer blocks
  Laravel 11 releases by default.
