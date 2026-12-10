<?php

namespace Geoto\Laravel\Exceptions;

/** 429: too many requests for your tier's per-minute limit. */
class RateLimitException extends GeotoException
{
    /** Seconds to wait before retrying. */
    public function retryAfter(): int
    {
        return (int) ($this->response?->header('Retry-After') ?: $this->response?->json('retry_after') ?: 60);
    }
}
