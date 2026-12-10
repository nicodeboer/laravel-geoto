<?php

namespace Geoto\Laravel\Data;

/**
 * One address that was added, removed or changed by a monthly BAG import.
 * For "changed", $oud and $nieuw hold the old and new straat, huisnummer,
 * huisletter, toevoeging, postcode and woonplaats.
 */
final class AddressChange extends Data
{
    public const ADDED = 'added';

    public const REMOVED = 'removed';

    public const CHANGED = 'changed';

    public readonly int $id;

    public readonly string $type;

    public readonly string $datasetDate;

    public readonly ?string $verblijfsobjectId;

    public readonly ?string $postcode;

    public readonly ?int $huisnummer;

    /** @var array<string, mixed>|null */
    public readonly ?array $oud;

    /** @var array<string, mixed>|null */
    public readonly ?array $nieuw;

    /** @param array<string, mixed> $attributes */
    protected function __construct(array $attributes)
    {
        parent::__construct($attributes);

        $this->id = (int) ($attributes['id'] ?? 0);
        $this->type = (string) ($attributes['type'] ?? '');
        $this->datasetDate = (string) ($attributes['dataset_date'] ?? '');
        $this->verblijfsobjectId = $attributes['verblijfsobject_id'] ?? null;
        $this->postcode = $attributes['postcode'] ?? null;
        $this->huisnummer = self::int($attributes['huisnummer'] ?? null);
        $this->oud = $attributes['oud'] ?? null;
        $this->nieuw = $attributes['nieuw'] ?? null;
    }

    /** @param array<string, mixed> $attributes */
    public static function fromArray(array $attributes): self
    {
        return new self($attributes);
    }

    public function isAdded(): bool
    {
        return $this->type === self::ADDED;
    }

    public function isRemoved(): bool
    {
        return $this->type === self::REMOVED;
    }

    public function isChanged(): bool
    {
        return $this->type === self::CHANGED;
    }

    /**
     * Fields whose value differs between $oud and $nieuw.
     *
     * @return array<string, array{0: mixed, 1: mixed}> field => [old, new]
     */
    public function diff(): array
    {
        $diff = [];

        foreach (array_unique([...array_keys($this->oud ?? []), ...array_keys($this->nieuw ?? [])]) as $field) {
            $old = $this->oud[$field] ?? null;
            $new = $this->nieuw[$field] ?? null;

            if ($old !== $new) {
                $diff[$field] = [$old, $new];
            }
        }

        return $diff;
    }
}
