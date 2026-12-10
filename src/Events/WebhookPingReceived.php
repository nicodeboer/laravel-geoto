<?php

namespace Geoto\Laravel\Events;

/** A test ping sent with Geoto::webhooks()->test($id). */
class WebhookPingReceived
{
    public function __construct(public readonly string $deliveryId) {}
}
