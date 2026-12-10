<?php

namespace Geoto\Laravel\Data;

use Illuminate\Support\Collection;

/**
 * All outcomes of a batch, in input order, however many requests it took.
 */
final class BatchResult extends Data
{
    /** @var Collection<int, BatchItem> */
    public readonly Collection $items;

    /** @param list<array<string, mixed>> $items */
    public function __construct(array $items)
    {
        parent::__construct(['data' => $items, 'meta' => [
            'total' => count($items),
            'found' => count(array_filter($items, fn ($i) => ($i['status'] ?? null) === BatchItem::FOUND)),
            'not_found' => count(array_filter($items, fn ($i) => ($i['status'] ?? null) === BatchItem::NOT_FOUND)),
            'invalid' => count(array_filter($items, fn ($i) => ($i['status'] ?? null) === BatchItem::INVALID)),
        ]]);

        $this->items = collect($items)->map(fn (array $item) => BatchItem::fromArray($item))->values();
    }

    /** @return Collection<int, BatchItem> */
    public function found(): Collection
    {
        return $this->items->filter->found()->values();
    }

    /** @return Collection<int, BatchItem> */
    public function notFound(): Collection
    {
        return $this->items->filter->notFound()->values();
    }

    /** @return Collection<int, BatchItem> */
    public function invalid(): Collection
    {
        return $this->items->filter->invalid()->values();
    }

    /** Find the outcome for one of your own references. */
    public function forReferentie(string $referentie): ?BatchItem
    {
        return $this->items->first(fn (BatchItem $item) => $item->referentie === $referentie);
    }

    public function count(): int
    {
        return $this->items->count();
    }
}
