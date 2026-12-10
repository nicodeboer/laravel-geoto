<?php

namespace Geoto\Laravel\Data;

/**
 * The canonical Geoto address object. Coordinates are null on the free tier.
 */
class Address extends Data
{
    public readonly string $straat;

    public readonly int $huisnummer;

    public readonly ?string $toevoeging;

    public readonly string $postcode;

    public readonly string $woonplaats;

    public readonly ?string $gemeente;

    public readonly ?string $provincie;

    public readonly string $land;

    public readonly ?float $lat;

    public readonly ?float $lng;

    public readonly BagIds $bag;

    /** @param array<string, mixed> $attributes */
    protected function __construct(array $attributes)
    {
        parent::__construct($attributes);

        $this->straat = (string) ($attributes['straat'] ?? '');
        $this->huisnummer = (int) ($attributes['huisnummer'] ?? 0);
        $this->toevoeging = $attributes['toevoeging'] ?? null;
        $this->postcode = (string) ($attributes['postcode'] ?? '');
        $this->woonplaats = (string) ($attributes['woonplaats'] ?? '');
        $this->gemeente = $attributes['gemeente'] ?? null;
        $this->provincie = $attributes['provincie'] ?? null;
        $this->land = (string) ($attributes['land'] ?? 'Nederland');
        $this->lat = self::float($attributes['lat'] ?? null);
        $this->lng = self::float($attributes['lng'] ?? null);
        $this->bag = BagIds::fromArray($attributes['bag'] ?? null);
    }

    /** @param array<string, mixed> $attributes */
    public static function fromArray(array $attributes): static
    {
        return new static($attributes);
    }

    /**
     * House number with its addition as written in the Netherlands: 12, 12A or 12-bis.
     */
    public function nummer(): string
    {
        if ($this->toevoeging === null || $this->toevoeging === '') {
            return (string) $this->huisnummer;
        }

        $separator = strlen($this->toevoeging) === 1 && ctype_alpha($this->toevoeging) ? '' : '-';

        return $this->huisnummer.$separator.$this->toevoeging;
    }

    /**
     * Single-line address, e.g. "Kalverstraat 1A, 1012NX Amsterdam".
     */
    public function label(): string
    {
        return "{$this->straat} {$this->nummer()}, {$this->postcode} {$this->woonplaats}";
    }

    /** @return list<string> Street line and postcode/city line for an envelope or invoice. */
    public function lines(): array
    {
        return [
            "{$this->straat} {$this->nummer()}",
            substr($this->postcode, 0, 4).' '.substr($this->postcode, 4).'  '.strtoupper($this->woonplaats),
        ];
    }

    public function hasCoordinates(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }
}
