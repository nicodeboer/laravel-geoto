<?php

namespace Geoto\Laravel\Data;

/**
 * The outcome for one address of a batch, in input order.
 */
final class BatchItem extends Data
{
    public const FOUND = 'found';

    public const NOT_FOUND = 'not_found';

    public const INVALID = 'invalid';

    public readonly int $index;

    public readonly ?string $referentie;

    public readonly string $status;

    public readonly ?Address $adres;

    /** @var array<string, list<string>> */
    public readonly array $errors;

    /** @param array<string, mixed> $attributes */
    protected function __construct(array $attributes)
    {
        parent::__construct($attributes);

        $this->index = (int) ($attributes['index'] ?? 0);
        $this->referentie = isset($attributes['referentie']) ? (string) $attributes['referentie'] : null;
        $this->status = (string) ($attributes['status'] ?? self::NOT_FOUND);
        $this->adres = isset($attributes['adres']) ? Address::fromArray($attributes['adres']) : null;
        $this->errors = $attributes['errors'] ?? [];
    }

    /** @param array<string, mixed> $attributes */
    public static function fromArray(array $attributes): self
    {
        return new self($attributes);
    }

    public function found(): bool
    {
        return $this->status === self::FOUND;
    }

    public function notFound(): bool
    {
        return $this->status === self::NOT_FOUND;
    }

    public function invalid(): bool
    {
        return $this->status === self::INVALID;
    }
}
