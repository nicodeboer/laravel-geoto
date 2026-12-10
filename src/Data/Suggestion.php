<?php

namespace Geoto\Laravel\Data;

/**
 * An autocomplete suggestion: a street (no house number typed yet) or an
 * address. Suggestions carry no coordinates; look the chosen address up with
 * Geoto::address() or Geoto::find().
 */
final class Suggestion extends Data
{
    public const STREET = 'street';

    public const ADDRESS = 'address';

    public readonly string $type;

    public readonly string $label;

    public readonly string $straat;

    public readonly string $woonplaats;

    public readonly ?int $huisnummer;

    public readonly ?string $toevoeging;

    public readonly ?string $postcode;

    public readonly ?string $gemeente;

    public readonly ?string $provincie;

    public readonly ?int $aantalAdressen;

    /** @param array<string, mixed> $attributes */
    protected function __construct(array $attributes)
    {
        parent::__construct($attributes);

        $this->type = (string) ($attributes['type'] ?? self::ADDRESS);
        $this->label = (string) ($attributes['label'] ?? '');
        $this->straat = (string) ($attributes['straat'] ?? '');
        $this->woonplaats = (string) ($attributes['woonplaats'] ?? '');
        $this->huisnummer = self::int($attributes['huisnummer'] ?? null);
        $this->toevoeging = $attributes['toevoeging'] ?? null;
        $this->postcode = $attributes['postcode'] ?? null;
        $this->gemeente = $attributes['gemeente'] ?? null;
        $this->provincie = $attributes['provincie'] ?? null;
        $this->aantalAdressen = self::int($attributes['aantal_adressen'] ?? null);
    }

    /** @param array<string, mixed> $attributes */
    public static function fromArray(array $attributes): self
    {
        return new self($attributes);
    }

    public function isStreet(): bool
    {
        return $this->type === self::STREET;
    }

    public function isAddress(): bool
    {
        return $this->type === self::ADDRESS;
    }
}
