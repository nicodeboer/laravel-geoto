<?php

namespace Geoto\Laravel\Data;

use Carbon\CarbonImmutable;

/**
 * A webhook endpoint registered on your Geoto account. $secret is only set
 * in the response to creating it: store it then, it is never shown again.
 */
final class WebhookEndpoint extends Data
{
    public readonly int $id;

    public readonly string $url;

    /** @var list<string>|null */
    public readonly ?array $postcodes;

    /** @var list<string> */
    public readonly array $events;

    public readonly ?string $description;

    public readonly bool $active;

    public readonly int $failureCount;

    public readonly ?CarbonImmutable $lastSuccessAt;

    public readonly ?CarbonImmutable $lastFailureAt;

    public readonly ?CarbonImmutable $createdAt;

    public readonly ?string $secret;

    /** @param array<string, mixed> $attributes */
    protected function __construct(array $attributes)
    {
        parent::__construct($attributes);

        $this->id = (int) ($attributes['id'] ?? 0);
        $this->url = (string) ($attributes['url'] ?? '');
        $this->postcodes = $attributes['postcodes'] ?? null;
        $this->events = $attributes['events'] ?? [];
        $this->description = $attributes['description'] ?? null;
        $this->active = (bool) ($attributes['active'] ?? true);
        $this->failureCount = (int) ($attributes['failure_count'] ?? 0);
        $this->lastSuccessAt = self::date($attributes['last_success_at'] ?? null);
        $this->lastFailureAt = self::date($attributes['last_failure_at'] ?? null);
        $this->createdAt = self::date($attributes['created_at'] ?? null);
        $this->secret = $attributes['secret'] ?? null;
    }

    /** @param array<string, mixed> $attributes */
    public static function fromArray(array $attributes): self
    {
        return new self($attributes);
    }

    private static function date(?string $value): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::parse($value);
    }
}
