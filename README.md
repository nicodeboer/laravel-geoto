# Geoto for Laravel

[![Tests](https://github.com/nicodeboer/laravel-geoto/actions/workflows/tests.yml/badge.svg)](https://github.com/nicodeboer/laravel-geoto/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

Gevalideerde Nederlandse adressen in je Laravel-app, rechtstreeks uit de BAG via de [Geoto API](https://geoto.nl).
Postcode + huisnummer erin, een compleet adres met coördinaten eruit.

```php
use Geoto\Laravel\Facades\Geoto;

$adres = Geoto::address('1012 NX', 1);

$adres->straat;      // "Kalverstraat"
$adres->woonplaats;  // "Amsterdam"
$adres->lat;         // 52.3731
$adres->label();     // "Kalverstraat 1, 1012NX Amsterdam"
```

- Getypeerde objecten met IDE-autocomplete in plaats van losse arrays
- Validatieregel `DutchAddress` voor formulieren
- Ingebouwde cache: hetzelfde adres betaal je één keer per dag
- Batches van elke omvang (automatisch in stukken van 100)
- Webhooks ontvangen met handtekeningcontrole en Laravel-events
- Nette exceptions per foutsoort

Ondersteunt PHP 8.3+ en Laravel 12 en 13.

## Installatie

```bash
composer require geoto/laravel
```

Zet je API-sleutel in `.env` (aan te maken in je [Geoto-dashboard](https://geoto.nl)):

```dotenv
GEOTO_API_KEY=geo_live_...
```

Met een sandbox-sleutel (`geo_test_...`) kost niets een credit en krijg je altijd voorbeelddata terug. Handig voor je lokale omgeving en CI.

De config publiceren is optioneel:

```bash
php artisan vendor:publish --tag=geoto-config
```

## Adressen opzoeken

```php
$adres = Geoto::address('1012NX', 1, 'A');  // gooit AddressNotFoundException als het adres niet bestaat
$adres = Geoto::find('1012NX', 1);          // of null
Geoto::exists('1012NX', 1);                 // true / false
```

Postcodes mogen met spatie en in kleine letters; de package normaliseert ze.

Het `Address`-object:

| Property / methode | Voorbeeld |
|---|---|
| `straat`, `huisnummer`, `toevoeging` | `"Kalverstraat"`, `1`, `"A"` |
| `postcode`, `woonplaats`, `gemeente`, `provincie`, `land` | `"1012NX"`, `"Amsterdam"`, … |
| `lat`, `lng` | `52.3731`, `4.8926` (`null` op de gratis tier) |
| `bag->verblijfsobjectId`, `bag->nummeraanduidingId`, `bag->objectType` | BAG-identificaties |
| `nummer()` | `"1A"`, `"12-bis"` |
| `label()` | `"Kalverstraat 1A, 1012NX Amsterdam"` |
| `lines()` | `["Kalverstraat 1A", "1012 NX  AMSTERDAM"]` (voor een envelop of factuur) |
| `hasCoordinates()`, `toArray()` | |

### Pandkenmerken

```php
$details = Geoto::details('1012NX', 1);

$details->gebruiksdoelen;  // ["woonfunctie"]
$details->oppervlakte;     // 85 (m²)
$details->bouwjaar;        // 1932
$details->pandId;          // "0363100000000001"
$details->isWoning();      // true
```

## Autocomplete

```php
$suggesties = Geoto::autocomplete('Kalverstraat 1', limit: 5);

foreach ($suggesties as $suggestie) {
    $suggestie->label;      // "Kalverstraat 1, 1012NX Amsterdam"
    $suggestie->isStreet(); // straat zonder huisnummer, of een volledig adres
}
```

Werkt met "postcode eerst" (`1012NX 1`) en "straat eerst" (`Kalverstraat, Amst`). Stuur vanuit de frontend pas een verzoek na ongeveer 250 ms zonder toetsaanslag.

## Locatie

```php
Geoto::reverse(52.3731, 4.8926);                     // dichtstbijzijnde adres (NearbyAddress) of null
Geoto::reverseMany(52.3731, 4.8926, radius: 100);    // meerdere, dichtstbij eerst

Geoto::nearby(52.3731, 4.8926, radius: 500, gebruiksdoel: 'winkelfunctie');
Geoto::nearbyAddress('1012NX', 1, radius: 250);      // rond een adres

$afstand = Geoto::distance('1012NX', 1, '3511AA', 5);
$afstand->kilometers();                              // 35.1 (hemelsbreed)
```

`NearbyAddress` is een `Address` met extra `afstand` (in meters).

## Batchvalidatie

```php
$resultaat = Geoto::batch(
    Klant::cursor()->map(fn ($klant) => [
        'postcode'   => $klant->postcode,
        'huisnummer' => $klant->huisnummer,
        'toevoeging' => $klant->toevoeging,
        'referentie' => (string) $klant->id,
    ])
);

$resultaat->found();     // Collection<BatchItem>
$resultaat->notFound();
$resultaat->invalid();   // met $item->errors

foreach ($resultaat->notFound() as $item) {
    Klant::find($item->referentie)->update(['adres_ongeldig' => true]);
}
```

Je kunt elke iterable meegeven, ook een lazy collection. De package verstuurt per 100 adressen en houdt de volgorde (`$item->index`) aan. Elk adres kost evenveel als een losse lookup.

## Validatieregel

```php
use Geoto\Laravel\Rules\DutchAddress;

$request->validate([
    'postcode'   => ['required', 'string'],
    'huisnummer' => ['required', 'integer', new DutchAddress],
    'toevoeging' => ['nullable', 'string'],
]);

// Daarna kost dit niets extra: de lookup komt uit de cache.
$adres = Geoto::address($request->postcode, $request->huisnummer, $request->toevoeging);
```

- Heten je velden anders? Gebruik dan `new DutchAddress(postcodeField: 'zip', toevoegingField: 'suffix')`.
- Bij geneste invoer (`adressen.*.huisnummer`) pakt de regel automatisch de postcode van hetzelfde item.
- Is Geoto onbereikbaar, of zijn je credits op? Dan laat de regel de invoer standaard door, zodat je checkout niet stilvalt. Met `(new DutchAddress)->strict()` of `GEOTO_VALIDATION_FAIL_OPEN=false` faalt de validatie in dat geval.
- Foutmeldingen zijn er in het Nederlands en Engels. Publiceer ze met `php artisan vendor:publish --tag=geoto-lang` om ze aan te passen.

## Adreswijzigingen

Na elke maandelijkse BAG-import houdt Geoto bij welke adressen zijn toegevoegd, vervallen of gewijzigd. Zo houd je je eigen bestand actueel:

```php
foreach (Geoto::changes(since: '2026-12-01', postcodes: ['1012', '3511']) as $wijziging) {
    if ($wijziging->isRemoved()) {
        Klant::where('verblijfsobject_id', $wijziging->verblijfsobjectId)->update(['adres_vervallen' => true]);
    } elseif ($wijziging->isChanged()) {
        $wijziging->diff(); // ['straat' => ['Oude naam', 'Nieuwe naam']]
    }
}
```

De package haalt de pagina's pas op terwijl je erdoorheen loopt, als `LazyCollection`. Elke pagina is één call. Bewaar het laatste `$wijziging->id` en geef dat de volgende keer mee als `after:`.

## Webhooks

Laat Geoto de wijzigingen pushen in plaats van zelf te pollen. Hiervoor heb je een betaalde live-sleutel nodig.

**1. Route registreren** (bijv. in `routes/web.php`). De route controleert de handtekening en heeft geen CSRF-check:

```php
Route::geotoWebhooks('webhooks/geoto');
```

**2. Endpoint aanmelden bij Geoto**, bijvoorbeeld eenmalig in Tinker:

```php
$endpoint = Geoto::webhooks()->create(route('geoto.webhooks'), postcodes: ['1012']);
$endpoint->secret; // whsec_... — wordt maar één keer getoond
```

```dotenv
GEOTO_WEBHOOK_SECRET=whsec_...
```

**3. Luisteren** naar het event:

```php
use Geoto\Laravel\Events\AddressChangesReceived;

class SyncAddressChanges implements ShouldQueue
{
    public function handle(AddressChangesReceived $event): void
    {
        // $event->changes is een Collection<AddressChange>
        // $event->deliveryId: hiermee negeer je een opnieuw verstuurde levering
    }
}
```

Grote imports komen binnen als meerdere leveringen (`$event->page`). Laat de listener op de queue draaien: Geoto verwacht binnen 10 seconden een 2xx-antwoord.

Overige beheer-acties: `Geoto::webhooks()->all()`, `->test($id)` (stuurt een `WebhookPingReceived`) en `->delete($id)`.

Heb je een eigen controller? Gebruik dan de middleware `geoto.webhook`, of `WebhookSignature::verify($body, $header, $secret)`.

## Foutafhandeling

Alle exceptions erven van `Geoto\Laravel\Exceptions\GeotoException`, met `$status`, `$errorCode` en `$response`:

| Exception | Wanneer |
|---|---|
| `AddressNotFoundException` | 404: adres bestaat niet |
| `ValidationException` | 422: ongeldige parameters (`->errors()`) |
| `InsufficientCreditsException` | 402: credits op of gratis maandlimiet bereikt (`->isFreeTierLimit()`) |
| `TierNotSupportedException` | 403: endpoint niet beschikbaar voor je tier |
| `RateLimitException` | 429: te veel verzoeken (`->retryAfter()` in seconden) |
| `AuthenticationException` | 401: ongeldige of ingetrokken sleutel |
| `ConnectionException` | Geoto onbereikbaar of time-out |
| `MissingApiKeyException` | geen `GEOTO_API_KEY` ingesteld |

Verbindingsfouten en 5xx-fouten worden automatisch opnieuw geprobeerd (`GEOTO_RETRIES`, standaard 2). Een 429 wordt niet opnieuw geprobeerd.

## Configuratie

| `.env` | Standaard | |
|---|---|---|
| `GEOTO_API_KEY` | — | Je API-sleutel |
| `GEOTO_CACHE_TTL` | `86400` | Seconden dat een lookup gecachet blijft; `0` = uit |
| `GEOTO_CACHE_STORE` | default store | Cache store |
| `GEOTO_TIMEOUT` / `GEOTO_CONNECT_TIMEOUT` | `5` / `2` | Seconden |
| `GEOTO_RETRIES` | `2` | Extra pogingen bij 5xx en verbindingsfouten |
| `GEOTO_VALIDATION_FAIL_OPEN` | `true` | Gedrag van `DutchAddress` als Geoto niet antwoordt |
| `GEOTO_WEBHOOK_SECRET` | — | `whsec_...` van je webhook |
| `GEOTO_WEBHOOK_TOLERANCE` | `300` | Maximale leeftijd van een webhook-handtekening (seconden) |

Werk je met meerdere sleutels, bijvoorbeeld per tenant? Gebruik dan `Geoto::withKey($tenant->geoto_key)->address(...)`. De cache is per sleutel gescheiden.

## Testen in je eigen app

Gebruik een sandbox-sleutel in CI, of fake de HTTP-calls:

```php
Http::fake([
    'geoto.nl/api/v1/address*' => Http::response(['data' => [
        'straat' => 'Teststraat', 'huisnummer' => 1, 'toevoeging' => null, 'postcode' => '1234AB',
        'woonplaats' => 'Teststad', 'gemeente' => 'Testgemeente', 'provincie' => 'Noord-Holland',
        'land' => 'Nederland', 'lat' => 52.37, 'lng' => 4.90, 'bag' => [],
    ]]),
]);
```

Zet in `phpunit.xml` ook `GEOTO_CACHE_TTL=0`, of gebruik de `array`-cache.

## Bijdragen

Issues en pull requests zijn welkom op [GitHub](https://github.com/nicodeboer/laravel-geoto). Draai de tests met:

```bash
composer install
vendor/bin/phpunit
```

Vond je een beveiligingsprobleem? Meld het dan niet in een publiek issue, maar via een [private security advisory](https://github.com/nicodeboer/laravel-geoto/security/advisories/new).

## Licentie

Open source onder de [MIT-licentie](LICENSE). Je mag de package vrij gebruiken, aanpassen en verspreiden, ook in commerciële projecten. Voor de Geoto API zelf gelden de [algemene voorwaarden van Geoto](https://geoto.nl/algemene-voorwaarden).
