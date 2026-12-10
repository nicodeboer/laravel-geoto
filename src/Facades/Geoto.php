<?php

namespace Geoto\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Geoto\Laravel\Geoto withKey(string $key)
 * @method static \Geoto\Laravel\Geoto withoutCache()
 * @method static \Geoto\Laravel\Data\Address address(string $postcode, int $huisnummer, ?string $toevoeging = null)
 * @method static \Geoto\Laravel\Data\Address|null find(string $postcode, int $huisnummer, ?string $toevoeging = null)
 * @method static bool exists(string $postcode, int $huisnummer, ?string $toevoeging = null)
 * @method static \Geoto\Laravel\Data\AddressDetails details(string $postcode, int $huisnummer, ?string $toevoeging = null)
 * @method static \Illuminate\Support\Collection<int, \Geoto\Laravel\Data\Suggestion> autocomplete(string $query, int $limit = 10)
 * @method static \Geoto\Laravel\Data\BatchResult batch(iterable $addresses)
 * @method static \Geoto\Laravel\Data\NearbyAddress|null reverse(float $lat, float $lng, int $radius = 50)
 * @method static \Illuminate\Support\Collection<int, \Geoto\Laravel\Data\NearbyAddress> reverseMany(float $lat, float $lng, int $radius = 50, int $limit = 10)
 * @method static \Illuminate\Support\Collection<int, \Geoto\Laravel\Data\NearbyAddress> nearby(float $lat, float $lng, int $radius = 250, int $limit = 25, ?string $gebruiksdoel = null)
 * @method static \Illuminate\Support\Collection<int, \Geoto\Laravel\Data\NearbyAddress> nearbyAddress(string $postcode, int $huisnummer, ?string $toevoeging = null, int $radius = 250, int $limit = 25, ?string $gebruiksdoel = null)
 * @method static \Geoto\Laravel\Data\Distance distance(string $fromPostcode, int $fromHuisnummer, string $toPostcode, int $toHuisnummer, ?string $fromToevoeging = null, ?string $toToevoeging = null)
 * @method static \Illuminate\Support\LazyCollection<int, \Geoto\Laravel\Data\AddressChange> changes(string|\DateTimeInterface|null $since = null, array $postcodes = [], array $types = [], int $after = 0, int $pageSize = 1000)
 * @method static \Geoto\Laravel\Webhooks\WebhookManager webhooks()
 * @method static string normalisePostcode(string $postcode)
 *
 * @see \Geoto\Laravel\Geoto
 */
class Geoto extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Geoto\Laravel\Geoto::class;
    }
}
