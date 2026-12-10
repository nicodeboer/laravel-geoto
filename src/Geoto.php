<?php

namespace Geoto\Laravel;

use Geoto\Laravel\Data\Address;
use Geoto\Laravel\Data\AddressChange;
use Geoto\Laravel\Data\AddressDetails;
use Geoto\Laravel\Data\BatchResult;
use Geoto\Laravel\Data\Distance;
use Geoto\Laravel\Data\NearbyAddress;
use Geoto\Laravel\Data\Suggestion;
use Geoto\Laravel\Exceptions\AddressNotFoundException;
use Geoto\Laravel\Exceptions\ConnectionException;
use Geoto\Laravel\Exceptions\GeotoException;
use Geoto\Laravel\Exceptions\MissingApiKeyException;
use Geoto\Laravel\Webhooks\WebhookManager;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException as HttpConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Client for the Geoto API (https://geoto.nl/documentatie).
 *
 * Every method throws a GeotoException subclass on failure:
 * AuthenticationException (401), InsufficientCreditsException (402),
 * TierNotSupportedException (403), AddressNotFoundException (404),
 * ValidationException (422), RateLimitException (429) or ConnectionException.
 */
class Geoto
{
    public const VERSION = '1.0.0';

    public const BATCH_SIZE = 100;

    /**
     * @param  array<string, mixed>  $config  The `geoto` config array
     */
    public function __construct(
        protected Http $http,
        protected array $config,
        protected ?Cache $cache = null,
    ) {}

    /**
     * A copy of the client that uses another API key, e.g. per tenant.
     */
    public function withKey(string $key): static
    {
        $clone = clone $this;
        $clone->config['key'] = $key;

        return $clone;
    }

    /**
     * A copy of the client that never reads or writes the lookup cache.
     */
    public function withoutCache(): static
    {
        $clone = clone $this;
        $clone->cache = null;

        return $clone;
    }

    // ---------------------------------------------------------------------
    // Addresses
    // ---------------------------------------------------------------------

    /**
     * Look up an address by postcode + huisnummer (+ toevoeging).
     *
     * @throws AddressNotFoundException when the address does not exist
     */
    public function address(string $postcode, int $huisnummer, ?string $toevoeging = null): Address
    {
        $data = $this->cached('address', $query = $this->addressQuery($postcode, $huisnummer, $toevoeging),
            fn () => $this->get('address', $query)['data']);

        return Address::fromArray($data);
    }

    /**
     * Like address(), but returns null instead of throwing when the address does not exist.
     */
    public function find(string $postcode, int $huisnummer, ?string $toevoeging = null): ?Address
    {
        try {
            return $this->address($postcode, $huisnummer, $toevoeging);
        } catch (AddressNotFoundException) {
            return null;
        }
    }

    /**
     * Whether the address exists in the BAG.
     */
    public function exists(string $postcode, int $huisnummer, ?string $toevoeging = null): bool
    {
        return $this->find($postcode, $huisnummer, $toevoeging) !== null;
    }

    /**
     * Address plus building characteristics (gebruiksdoel, oppervlakte, bouwjaar).
     * Not available on the free tier.
     */
    public function details(string $postcode, int $huisnummer, ?string $toevoeging = null): AddressDetails
    {
        $data = $this->cached('details', $query = $this->addressQuery($postcode, $huisnummer, $toevoeging),
            fn () => $this->get('address/details', $query)['data']);

        return AddressDetails::fromArray($data);
    }

    /**
     * Suggestions while typing: "1234AB 1", "Kalverstraat 1", "Kalverstraat, Amst".
     *
     * @return Collection<int, Suggestion>
     */
    public function autocomplete(string $query, int $limit = 10): Collection
    {
        $data = $this->get('address/autocomplete', ['q' => $query, 'limit' => $limit])['data'];

        return collect($data)->map(fn (array $item) => Suggestion::fromArray($item));
    }

    /**
     * Validate up to any number of addresses; sent in requests of 100.
     * Each item is ['postcode' => ..., 'huisnummer' => ..., 'toevoeging' => ?, 'referentie' => ?].
     * Results keep the input order; BatchItem::$index is the position in $addresses.
     *
     * @param  iterable<int, array<string, mixed>>  $addresses
     */
    public function batch(iterable $addresses): BatchResult
    {
        $items = [];

        foreach (LazyCollection::make(fn () => yield from $addresses)->values()->chunk(self::BATCH_SIZE) as $chunk) {
            $offset = count($items);
            $payload = $chunk->map(fn (array $address) => array_filter([
                'postcode' => isset($address['postcode']) ? $this->normalisePostcode((string) $address['postcode']) : null,
                'huisnummer' => $address['huisnummer'] ?? null,
                'toevoeging' => $address['toevoeging'] ?? null,
                'referentie' => isset($address['referentie']) ? (string) $address['referentie'] : null,
            ], fn ($value) => $value !== null && $value !== ''))->values()->all();

            foreach ($this->post('address/batch', ['addresses' => $payload])['data'] as $item) {
                $items[] = [...$item, 'index' => $offset + (int) ($item['index'] ?? 0)];
            }
        }

        return new BatchResult($items);
    }

    // ---------------------------------------------------------------------
    // Location
    // ---------------------------------------------------------------------

    /**
     * The address nearest to a coordinate, or null when none lies within $radius metres.
     */
    public function reverse(float $lat, float $lng, int $radius = 50): ?NearbyAddress
    {
        return $this->reverseMany($lat, $lng, $radius, 1)->first();
    }

    /**
     * The $limit addresses nearest to a coordinate, nearest first.
     *
     * @return Collection<int, NearbyAddress>
     */
    public function reverseMany(float $lat, float $lng, int $radius = 50, int $limit = 10): Collection
    {
        try {
            $data = $this->get('address/reverse', compact('lat', 'lng', 'radius', 'limit'))['data'];
        } catch (AddressNotFoundException) {
            return collect();
        }

        return collect($data)->map(fn (array $item) => NearbyAddress::fromArray($item));
    }

    /**
     * Addresses within $radius metres of a coordinate, nearest first.
     * Optionally filtered on gebruiksdoel (woonfunctie, winkelfunctie, ...).
     * Not available on the free tier.
     *
     * @return Collection<int, NearbyAddress>
     */
    public function nearby(float $lat, float $lng, int $radius = 250, int $limit = 25, ?string $gebruiksdoel = null): Collection
    {
        return $this->nearbyQuery(compact('lat', 'lng', 'radius', 'limit', 'gebruiksdoel'));
    }

    /**
     * Addresses within $radius metres of an address, nearest first (the address itself included).
     * Not available on the free tier.
     *
     * @return Collection<int, NearbyAddress>
     */
    public function nearbyAddress(
        string $postcode,
        int $huisnummer,
        ?string $toevoeging = null,
        int $radius = 250,
        int $limit = 25,
        ?string $gebruiksdoel = null,
    ): Collection {
        return $this->nearbyQuery([...$this->addressQuery($postcode, $huisnummer, $toevoeging), ...compact('radius', 'limit', 'gebruiksdoel')]);
    }

    /**
     * Straight-line distance between two addresses.
     */
    public function distance(
        string $fromPostcode,
        int $fromHuisnummer,
        string $toPostcode,
        int $toHuisnummer,
        ?string $fromToevoeging = null,
        ?string $toToevoeging = null,
    ): Distance {
        $data = $this->get('distance', [
            'from_postcode' => $this->normalisePostcode($fromPostcode),
            'from_huisnummer' => $fromHuisnummer,
            'from_toevoeging' => $fromToevoeging,
            'to_postcode' => $this->normalisePostcode($toPostcode),
            'to_huisnummer' => $toHuisnummer,
            'to_toevoeging' => $toToevoeging,
        ])['data'];

        return Distance::fromArray($data);
    }

    // ---------------------------------------------------------------------
    // Change feed and webhooks
    // ---------------------------------------------------------------------

    /**
     * Address changes from the monthly BAG imports, oldest first. Pages are
     * fetched lazily as you iterate; each page is one billed call.
     *
     * @param  string|\DateTimeInterface|null  $since  Only imports from this date
     * @param  list<string>  $postcodes  Postcode prefixes, e.g. ['1012', '3511AA']
     * @param  list<string>  $types  added, removed and/or changed
     * @param  int  $after  Resume after this change id (AddressChange::$id)
     * @return LazyCollection<int, AddressChange>
     */
    public function changes(
        string|\DateTimeInterface|null $since = null,
        array $postcodes = [],
        array $types = [],
        int $after = 0,
        int $pageSize = 1000,
    ): LazyCollection {
        $since = $since instanceof \DateTimeInterface ? $since->format('Y-m-d') : $since;

        return LazyCollection::make(function () use ($since, $postcodes, $types, $after, $pageSize) {
            do {
                $page = $this->get('changes', [
                    'since' => $since,
                    'postcode' => $postcodes ? implode(',', array_map($this->normalisePostcode(...), $postcodes)) : null,
                    'type' => $types ? implode(',', $types) : null,
                    'after' => $after,
                    'limit' => $pageSize,
                ]);

                foreach ($page['data'] as $change) {
                    yield AddressChange::fromArray($change);
                }

                $next = (int) ($page['meta']['next_cursor'] ?? $after);
                $hasMore = (bool) ($page['meta']['has_more'] ?? false) && $next > $after;
                $after = $next;
            } while ($hasMore);
        });
    }

    /**
     * Manage the webhook endpoints of your account.
     */
    public function webhooks(): WebhookManager
    {
        return new WebhookManager($this);
    }

    // ---------------------------------------------------------------------
    // HTTP
    // ---------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->send('get', $path, array_filter($query, fn ($value) => $value !== null && $value !== ''));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function post(string $path, array $body = []): array
    {
        return $this->send('post', $path, $body);
    }

    public function delete(string $path): void
    {
        $this->send('delete', $path);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function send(string $method, string $path, array $data = []): array
    {
        try {
            $response = $this->request()->{$method}(ltrim($path, '/'), $data);
        } catch (HttpConnectionException $e) {
            throw new ConnectionException('Could not reach the Geoto API: '.$e->getMessage(), 0, null, null, $e);
        }

        if ($response->failed()) {
            throw GeotoException::fromResponse($response);
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    protected function request(): PendingRequest
    {
        $key = $this->config['key'] ?? null;

        if (! is_string($key) || $key === '') {
            throw new MissingApiKeyException('No Geoto API key configured. Set GEOTO_API_KEY in your .env.');
        }

        return $this->http->baseUrl(rtrim((string) ($this->config['base_url'] ?? 'https://geoto.nl/api/v1'), '/'))
            ->withToken($key)
            ->acceptJson()
            ->withUserAgent('geoto-laravel/'.self::VERSION)
            ->timeout((float) ($this->config['timeout'] ?? 5))
            ->connectTimeout((float) ($this->config['connect_timeout'] ?? 2))
            ->retry(
                max(1, 1 + (int) ($this->config['retries'] ?? 2)),
                (int) ($this->config['retry_delay'] ?? 200),
                fn (\Throwable $e) => $e instanceof HttpConnectionException
                    || ($e instanceof RequestException && $e->response->serverError()),
                throw: false,
            );
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    public function normalisePostcode(string $postcode): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', $postcode));
    }

    /** @return array<string, mixed> */
    protected function addressQuery(string $postcode, int $huisnummer, ?string $toevoeging): array
    {
        $toevoeging = $toevoeging !== null ? trim($toevoeging) : null;

        return [
            'postcode' => $this->normalisePostcode($postcode),
            'huisnummer' => $huisnummer,
            'toevoeging' => $toevoeging === '' ? null : $toevoeging,
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return Collection<int, NearbyAddress>
     */
    protected function nearbyQuery(array $query): Collection
    {
        return collect($this->get('address/nearby', $query)['data'])
            ->map(fn (array $item) => NearbyAddress::fromArray($item));
    }

    /**
     * Cache successful lookups per API key, so tiers (with or without
     * coordinates) never share entries. Errors are never cached.
     *
     * @param  array<string, mixed>  $query
     * @param  callable(): array<string, mixed>  $fetch
     * @return array<string, mixed>
     */
    protected function cached(string $endpoint, array $query, callable $fetch): array
    {
        $ttl = (int) ($this->config['cache']['ttl'] ?? 0);

        if ($this->cache === null || $ttl <= 0) {
            return $fetch();
        }

        $key = implode(':', [
            $this->config['cache']['prefix'] ?? 'geoto',
            $endpoint,
            substr(hash('sha256', (string) ($this->config['key'] ?? '')), 0, 12),
            mb_strtolower(implode('|', array_map(fn ($v) => (string) $v, $query))),
        ]);

        return $this->cache->remember($key, $ttl, $fetch);
    }
}
