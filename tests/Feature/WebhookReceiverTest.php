<?php

namespace Geoto\Laravel\Tests\Feature;

use Geoto\Laravel\Events\AddressChangesReceived;
use Geoto\Laravel\Events\WebhookPingReceived;
use Geoto\Laravel\Tests\TestCase;
use Geoto\Laravel\Webhooks\WebhookSignature;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;

class WebhookReceiverTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        Route::geotoWebhooks('webhooks/geoto');
    }

    protected function deliver(array $payload, ?string $signature = null)
    {
        $body = json_encode($payload);

        return $this->call('POST', '/webhooks/geoto', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_GEOTO_SIGNATURE' => $signature ?? WebhookSignature::sign('whsec_test', $body),
        ], content: $body);
    }

    public function test_signed_change_delivery_dispatches_event(): void
    {
        Event::fake();

        $this->deliver([
            'event' => 'address.changes', 'delivery_id' => 'd-1', 'dataset_date' => '2026-12-01', 'page' => 2,
            'changes' => [['id' => 9, 'type' => 'added', 'postcode' => '1012NX', 'huisnummer' => 1]],
        ])->assertNoContent();

        Event::assertDispatched(AddressChangesReceived::class, fn ($e) => $e->deliveryId === 'd-1'
            && $e->page === 2 && $e->datasetDate === '2026-12-01' && $e->changes->first()->isAdded());
    }

    public function test_ping_dispatches_ping_event(): void
    {
        Event::fake();

        $this->deliver(['event' => 'ping', 'delivery_id' => 'p-1'])->assertNoContent();

        Event::assertDispatched(WebhookPingReceived::class, fn ($e) => $e->deliveryId === 'p-1');
    }

    public function test_wrong_signature_is_rejected(): void
    {
        Event::fake([AddressChangesReceived::class, WebhookPingReceived::class]);

        $this->deliver(['event' => 'ping'], WebhookSignature::sign('whsec_wrong', '{"event":"ping"}'))->assertStatus(401);
        $this->deliver(['event' => 'ping'], 'garbage')->assertStatus(401);

        Event::assertNothingDispatched();
    }

    public function test_route_is_named(): void
    {
        $this->assertSame(url('/webhooks/geoto'), route('geoto.webhooks'));
    }
}
