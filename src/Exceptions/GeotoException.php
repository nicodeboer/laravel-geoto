<?php

namespace Geoto\Laravel\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

/**
 * Base class for every error the Geoto client throws. $errorCode is the
 * machine-readable `error` field of the API (e.g. insufficient_balance).
 */
class GeotoException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly ?string $errorCode = null,
        public readonly ?Response $response = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    public static function fromResponse(Response $response): self
    {
        $status = $response->status();
        $body = $response->json();
        $body = is_array($body) ? $body : [];
        $message = (string) ($body['message'] ?? "Geoto API returned HTTP {$status}.");
        $code = isset($body['error']) ? (string) $body['error'] : null;

        return match (true) {
            $status === 401 => new AuthenticationException($message, $status, $code, $response),
            $status === 402 => new InsufficientCreditsException($message, $status, $code, $response),
            $status === 403 => new TierNotSupportedException($message, $status, $code, $response),
            $status === 404 => new AddressNotFoundException($message, $status, $code, $response),
            $status === 422 => new ValidationException($message, $status, $code, $response),
            $status === 429 => new RateLimitException($message, $status, $code, $response),
            default => new self($message, $status, $code, $response),
        };
    }
}
