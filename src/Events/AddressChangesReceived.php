<?php

namespace Geoto\Laravel\Events;

use Geoto\Laravel\Data\AddressChange;
use Illuminate\Support\Collection;

/**
 * A page of address changes from a BAG import arrived via webhook. Large
 * imports arrive as several pages (max 500 changes each). Use $deliveryId to
 * ignore a retried delivery you already processed.
 */
class AddressChangesReceived
{
    /**
     * @param  Collection<int, AddressChange>  $changes
     */
    public function __construct(
        public readonly Collection $changes,
        public readonly string $datasetDate,
        public readonly int $page,
        public readonly string $deliveryId,
    ) {}
}
