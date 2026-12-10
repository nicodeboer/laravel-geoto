# Changelog

## 1.0.0 — 2026-12-10

- First release: address lookup, details, autocomplete, reverse geocoding,
  nearby, distance, batch (auto-chunked), change feed (lazy pagination) and
  webhook management.
- `DutchAddress` validation rule (nl/en messages, fail-open by default).
- Webhook receiver: signature middleware, `Route::geotoWebhooks()` and events.
- Lookup cache per API key, typed exceptions, retries on 5xx/connection errors.
- Supports PHP 8.2+ with Laravel 12 and 13. Laravel 11 is not supported: it no
  longer receives security fixes and Composer blocks its releases by default.
