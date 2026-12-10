<?php

namespace Geoto\Laravel\Tests\Feature;

use Geoto\Laravel\Data\AddressChange;
use Geoto\Laravel\Data\NearbyAddress;
use Geoto\Laravel\Exceptions\AddressNotFoundException;
use Geoto\Laravel\Exceptions\AuthenticationException;
use Geoto\Laravel\Exceptions\ConnectionException;
use Geoto\Laravel\Exceptions\GeotoException;
use Geoto\Laravel\Exceptions\InsufficientCreditsException;
use Geoto\Laravel\Exceptions\MissingApiKeyException;
use Geoto\Laravel\Exceptions\RateLimitException;
use Geoto\Laravel\Exceptions\TierNotSupportedException;
use Geoto\Laravel\Exceptions\ValidationException;
use Geoto\Laravel\Facades\Geoto;
use Geoto\Laravel\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException as HttpConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;

class ClientTest extends TestCase
{
    public function test_address_lookup_maps_the_response_and_sends_auth(): void
    {
        Http::fake(['geoto.nl/api/v1/address*' => Http::response(['data' => $this->address()])]);

        $address = Geoto::address('1012 nx', 1, 'A');

        $this->assertSame('Kalverstraat', $address->straat);
        $this->assertSame('1A', $address->nummer());
        $this->assertSame('Kalverstraat 1A, 1012NX Amsterdam', $address->label());
        $this->assertSame(['Kalverstraat 1A', '1012 NX  AMSTERDAM'], $address->lines());
        $this->assertSame(52.3731, $address->lat);
        $this->assertSame('0363010000000001', $address->bag->verblijfsobjectId);
        $this->assertTrue($address->hasCoordinates());
        $this->assertSame($this->address(), $address->toArray());

        Http::assertSent(fn (Request $request) => $request->url() === 'https://geoto.nl/api/v1/address?postcode=1012NX&huisnummer=1&toevoeging=A'
            && $request->hasHeader('Authorization', 'Bearer geo_test_package')
            && str_starts_with($request->header('User-Agent')[0], 'geoto-laravel/'));
    }

    public function test_multi_character_toevoeging_is_written_with_a_dash(): void
    {
        Http::fake(['*' => Http::response(['data' => $this->address(['toevoeging' => 'bis', 'lat' => null, 'lng' => null])])]);

        $address = Geoto::address('1012NX', 1, 'bis');

        $this->assertSame('1-bis', $address->nummer());
        $this->assertFalse($address->hasCoordinates());
    }

    public function test_find_returns_null_and_exists_false_for_unknown_addresses(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Address not found.'], 404)]);

        $this->assertNull(Geoto::find('9999ZZ', 1));
        $this->assertFalse(Geoto::exists('9999ZZ', 1));
        $this->expectException(AddressNotFoundException::class);
        Geoto::address('9999ZZ', 1);
    }

    public function test_successful_lookups_are_cached_per_key(): void
    {
        Http::fake(['*' => Http::response(['data' => $this->address()])]);

        Geoto::address('1012NX', 1, 'A');
        Geoto::address('1012 nx', 1, 'a');
        Http::assertSentCount(1);

        Geoto::withKey('geo_live_other')->address('1012NX', 1, 'A');
        Http::assertSentCount(2);

        Geoto::withoutCache()->address('1012NX', 1, 'A');
        Http::assertSentCount(3);
    }

    public function test_errors_are_not_cached(): void
    {
        Http::fakeSequence()
            ->push(['message' => 'Address not found.'], 404)
            ->push(['data' => $this->address()]);

        $this->assertNull(Geoto::find('1012NX', 1));
        $this->assertNotNull(Geoto::find('1012NX', 1));
    }

    public function test_details_maps_building_characteristics(): void
    {
        Http::fake(['geoto.nl/api/v1/address/details*' => Http::response(['data' => [
            ...$this->address(),
            'verblijfsobject' => ['id' => '0363010000000001', 'gebruiksdoelen' => ['woonfunctie', 'winkelfunctie'], 'oppervlakte_m2' => 85, 'status' => 'Verblijfsobject in gebruik'],
            'pand' => ['id' => '0363100000000001', 'bouwjaar' => 1932],
        ]])]);

        $details = Geoto::details('1012NX', 1);

        $this->assertSame(85, $details->oppervlakte);
        $this->assertSame(1932, $details->bouwjaar);
        $this->assertSame('0363100000000001', $details->pandId);
        $this->assertTrue($details->isWoning());
        $this->assertTrue($details->hasGebruiksdoel('winkelfunctie'));
        $this->assertSame('Kalverstraat', $details->straat);
    }

    public function test_autocomplete_returns_streets_and_addresses(): void
    {
        Http::fake(['geoto.nl/api/v1/address/autocomplete*' => Http::response(['data' => [
            ['type' => 'street', 'label' => 'Kalverstraat, Amsterdam', 'straat' => 'Kalverstraat', 'woonplaats' => 'Amsterdam', 'aantal_adressen' => 212],
            ['type' => 'address', 'label' => 'Kalverstraat 1, 1012NX Amsterdam', 'straat' => 'Kalverstraat', 'huisnummer' => 1, 'toevoeging' => null, 'postcode' => '1012NX', 'woonplaats' => 'Amsterdam'],
        ]])]);

        $suggestions = Geoto::autocomplete('Kalverstraat', 5);

        $this->assertTrue($suggestions[0]->isStreet());
        $this->assertSame(212, $suggestions[0]->aantalAdressen);
        $this->assertTrue($suggestions[1]->isAddress());
        $this->assertSame('1012NX', $suggestions[1]->postcode);
        Http::assertSent(fn (Request $r) => $r['q'] === 'Kalverstraat' && $r['limit'] === 5);
    }

    public function test_reverse_returns_nearest_or_null(): void
    {
        Http::fakeSequence()
            ->push(['data' => [[...$this->address(), 'afstand_m' => 12.4]]])
            ->push(['message' => 'No address found within 50 m.'], 404);

        $nearest = Geoto::reverse(52.3731, 4.8926);
        $this->assertInstanceOf(NearbyAddress::class, $nearest);
        $this->assertSame(12.4, $nearest->afstand);

        $this->assertNull(Geoto::reverse(52.0, 5.0));
    }

    public function test_nearby_by_address_sends_address_and_filter(): void
    {
        Http::fake(['*' => Http::response(['data' => [[...$this->address(), 'afstand_m' => 0.0]], 'meta' => []])]);

        $result = Geoto::nearbyAddress('1012NX', 1, radius: 100, gebruiksdoel: 'winkelfunctie');

        $this->assertCount(1, $result);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'address/nearby')
            && $r['postcode'] === '1012NX' && $r['radius'] === 100 && $r['gebruiksdoel'] === 'winkelfunctie'
            && ! isset($r['lat']));
    }

    public function test_distance(): void
    {
        Http::fake(['*' => Http::response(['data' => [
            'van' => $this->address(), 'naar' => $this->address(['postcode' => '3511AA']),
            'afstand_m' => 35124.6, 'methode' => 'hemelsbreed',
        ]])]);

        $distance = Geoto::distance('1012NX', 1, '3511 aa', 5);

        $this->assertSame(35.1, $distance->kilometers());
        $this->assertSame('3511AA', $distance->naar->postcode);
        Http::assertSent(fn (Request $r) => $r['to_postcode'] === '3511AA' && ! isset($r['from_toevoeging']));
    }

    public function test_batch_is_chunked_per_hundred_and_keeps_global_indexes(): void
    {
        Http::fake(function (Request $request) {
            $items = $request['addresses'];

            return Http::response(['data' => array_map(fn ($item, $i) => [
                'index' => $i,
                'referentie' => $item['referentie'] ?? null,
                'status' => $item['huisnummer'] % 2 ? 'found' : 'not_found',
                'adres' => $item['huisnummer'] % 2 ? $this->address(['huisnummer' => $item['huisnummer']]) : null,
            ], $items, array_keys($items)), 'meta' => []]);
        });

        $input = array_map(fn ($n) => ['postcode' => '1012 nx', 'huisnummer' => $n, 'referentie' => "klant-{$n}"], range(1, 150));
        $result = Geoto::batch($input);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => count($r['addresses']) === 100 && $r['addresses'][0]['postcode'] === '1012NX');
        $this->assertSame(150, $result->count());
        $this->assertSame(149, $result->items[149]->index);
        $this->assertSame(75, $result->found()->count());
        $this->assertSame(150, $result->forReferentie('klant-150')->adres === null ? 150 : 0);
        $this->assertSame(101, $result->forReferentie('klant-101')->adres->huisnummer);
        $this->assertSame(75, $result->toArray()['meta']['not_found']);
    }

    public function test_changes_paginate_lazily(): void
    {
        Http::fakeSequence()
            ->push(['data' => [['id' => 1, 'type' => 'added'], ['id' => 2, 'type' => 'changed', 'oud' => ['straat' => 'A', 'postcode' => '1012NX'], 'nieuw' => ['straat' => 'B', 'postcode' => '1012NX']]], 'meta' => ['next_cursor' => 2, 'has_more' => true]])
            ->push(['data' => [['id' => 3, 'type' => 'removed']], 'meta' => ['next_cursor' => 3, 'has_more' => false]]);

        $changes = Geoto::changes(since: new \DateTimeImmutable('2026-12-01'), postcodes: ['1012 ab'], types: ['added', 'changed', 'removed'], pageSize: 2);

        Http::assertNothingSent();
        $all = $changes->all();

        $this->assertSame([1, 2, 3], array_map(fn (AddressChange $c) => $c->id, $all));
        $this->assertSame(['straat' => ['A', 'B']], $all[1]->diff());
        $this->assertTrue($all[2]->isRemoved());
        Http::assertSent(fn (Request $r) => $r['after'] === 0 && $r['since'] === '2026-12-01' && $r['postcode'] === '1012AB' && $r['type'] === 'added,changed,removed');
        Http::assertSent(fn (Request $r) => $r['after'] === 2);
    }

    /** @return array<string, array{int, array<string, mixed>, class-string<GeotoException>}> */
    public static function errorResponses(): array
    {
        return [
            '401' => [401, ['message' => 'Unauthenticated.', 'error' => 'invalid_api_key'], AuthenticationException::class],
            '402' => [402, ['message' => 'Insufficient balance.', 'error' => 'insufficient_balance'], InsufficientCreditsException::class],
            '403' => [403, ['message' => 'Not on free tier.', 'error' => 'tier_not_supported'], TierNotSupportedException::class],
            '422' => [422, ['message' => 'Invalid.', 'errors' => ['postcode' => ['Ongeldig']]], ValidationException::class],
            '429' => [429, ['message' => 'Too Many Requests.', 'error' => 'rate_limit_exceeded', 'retry_after' => 60], RateLimitException::class],
            '500' => [500, ['message' => 'Server Error'], GeotoException::class],
        ];
    }

    #[DataProvider('errorResponses')]
    public function test_error_responses_become_typed_exceptions(int $status, array $body, string $class): void
    {
        Http::fake(['*' => Http::response($body, $status, $status === 429 ? ['Retry-After' => '42'] : [])]);

        try {
            Geoto::address('1012NX', 1);
            $this->fail('No exception thrown');
        } catch (GeotoException $e) {
            $this->assertSame($class, $e::class);
            $this->assertSame($status, $e->status);
            $this->assertSame($body['error'] ?? null, $e->errorCode);
            $this->assertSame($body['message'], $e->getMessage());

            if ($e instanceof RateLimitException) {
                $this->assertSame(42, $e->retryAfter());
            }
            if ($e instanceof ValidationException) {
                $this->assertSame(['postcode' => ['Ongeldig']], $e->errors());
            }
        }
    }

    public function test_server_errors_are_retried(): void
    {
        Http::fakeSequence()->push([], 503)->push(['data' => $this->address()]);

        $this->assertSame('Kalverstraat', Geoto::address('1012NX', 1)->straat);
        Http::assertSentCount(2);
    }

    public function test_rate_limits_are_not_retried(): void
    {
        Http::fake(['*' => Http::response(['error' => 'rate_limit_exceeded'], 429)]);

        try {
            Geoto::address('1012NX', 1);
        } catch (RateLimitException) {
        }

        Http::assertSentCount(1);
    }

    public function test_free_tier_limit_is_recognisable(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Limit.', 'error' => 'free_tier_limit_reached'], 402)]);

        try {
            Geoto::address('1012NX', 1);
        } catch (InsufficientCreditsException $e) {
            $this->assertTrue($e->isFreeTierLimit());
        }
    }

    public function test_connection_failures_become_connection_exceptions(): void
    {
        Http::fake(fn () => throw new HttpConnectionException('timed out'));

        $this->expectException(ConnectionException::class);
        Geoto::address('1012NX', 1);
    }

    public function test_missing_key_fails_loudly(): void
    {
        config(['geoto.key' => null]);
        $this->app->forgetInstance(\Geoto\Laravel\Geoto::class);
        Geoto::clearResolvedInstances();

        $this->expectException(MissingApiKeyException::class);
        Geoto::address('1012NX', 1);
    }

    public function test_webhook_management(): void
    {
        Http::fake([
            'geoto.nl/api/v1/webhooks/7/test' => Http::response(['data' => ['delivered' => true, 'status' => 200]]),
            'geoto.nl/api/v1/webhooks/7' => Http::response(null, 204),
            'geoto.nl/api/v1/webhooks' => function (Request $r) {
                return $r->method() === 'POST'
                    ? Http::response(['data' => ['id' => 7, 'url' => $r['url'], 'postcodes' => $r['postcodes'], 'events' => ['added'], 'active' => true, 'failure_count' => 0, 'created_at' => '2026-12-10T12:00:00+00:00', 'secret' => 'whsec_abc']], 201)
                    : Http::response(['data' => [['id' => 7, 'url' => 'https://example.com/hook', 'events' => ['added'], 'active' => false, 'failure_count' => 10, 'last_failure_at' => '2026-12-09T08:00:00+00:00']]]);
            },
        ]);

        $created = Geoto::webhooks()->create('https://example.com/hook', postcodes: ['1012 ab'], events: ['added']);
        $this->assertSame('whsec_abc', $created->secret);
        $this->assertSame(['1012AB'], $created->postcodes);
        $this->assertSame('2026-12-10', $created->createdAt->toDateString());

        $endpoint = Geoto::webhooks()->all()->first();
        $this->assertFalse($endpoint->active);
        $this->assertNull($endpoint->secret);

        $this->assertTrue(Geoto::webhooks()->test(7)['delivered']);
        Geoto::webhooks()->delete(7);
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/webhooks/7'));
    }
}
