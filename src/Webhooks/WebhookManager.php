<?php

namespace Geoto\Laravel\Webhooks;

use Geoto\Laravel\Data\WebhookEndpoint;
use Geoto\Laravel\Geoto;
use Illuminate\Support\Collection;

/**
 * Register and manage webhook endpoints on your Geoto account. Requires a
 * paid live key; webhook management itself is free.
 */
class WebhookManager
{
    public function __construct(protected Geoto $geoto) {}

    /** @return Collection<int, WebhookEndpoint> */
    public function all(): Collection
    {
        return collect($this->geoto->get('webhooks')['data'] ?? [])
            ->map(fn (array $endpoint) => WebhookEndpoint::fromArray($endpoint));
    }

    /**
     * Register an endpoint. The returned object holds the signing secret
     * ($secret) — the only time Geoto shows it. Store it as GEOTO_WEBHOOK_SECRET.
     *
     * @param  list<string>  $postcodes  Only changes for these postcode prefixes (empty = all of NL)
     * @param  list<string>  $events  added, removed and/or changed (empty = all three)
     */
    public function create(string $url, array $postcodes = [], array $events = [], ?string $description = null): WebhookEndpoint
    {
        $body = array_filter([
            'url' => $url,
            'postcodes' => array_values(array_map($this->geoto->normalisePostcode(...), $postcodes)),
            'events' => array_values($events),
            'description' => $description,
        ], fn ($value) => $value !== null && $value !== []);

        return WebhookEndpoint::fromArray($this->geoto->post('webhooks', $body)['data']);
    }

    public function delete(int $id): void
    {
        $this->geoto->delete("webhooks/{$id}");
    }

    /**
     * Send a signed test ping. A successful ping re-enables a disabled endpoint.
     *
     * @return array{delivered: bool, status?: int, error?: string}
     */
    public function test(int $id): array
    {
        return $this->geoto->post("webhooks/{$id}/test")['data'];
    }
}
