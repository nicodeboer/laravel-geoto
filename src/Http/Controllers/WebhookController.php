<?php

namespace Geoto\Laravel\Http\Controllers;

use Geoto\Laravel\Data\AddressChange;
use Geoto\Laravel\Events\AddressChangesReceived;
use Geoto\Laravel\Events\WebhookPingReceived;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receives Geoto webhooks (signature already verified by the middleware)
 * and turns them into events. Answers fast: do slow work in a queued listener.
 */
class WebhookController
{
    public function __invoke(Request $request): Response
    {
        $payload = $request->json()->all();

        match ($payload['event'] ?? null) {
            'address.changes' => event(new AddressChangesReceived(
                changes: collect($payload['changes'] ?? [])->map(fn (array $change) => AddressChange::fromArray($change))->values(),
                datasetDate: (string) ($payload['dataset_date'] ?? ''),
                page: (int) ($payload['page'] ?? 1),
                deliveryId: (string) ($payload['delivery_id'] ?? ''),
            )),
            'ping' => event(new WebhookPingReceived((string) ($payload['delivery_id'] ?? ''))),
            default => null,
        };

        return response()->noContent();
    }
}
