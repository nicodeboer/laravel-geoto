<?php

namespace Geoto\Laravel\Webhooks;

use Geoto\Laravel\Exceptions\InvalidSignatureException;

/**
 * Geoto-Signature: t=<unix time>,v1=<hex HMAC-SHA256 of "<t>.<raw body>">
 */
final class WebhookSignature
{
    public const HEADER = 'Geoto-Signature';

    public static function sign(string $secret, string $payload, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
    }

    /**
     * @throws InvalidSignatureException
     */
    public static function verify(string $payload, ?string $header, string $secret, int $tolerance = 300, ?int $now = null): void
    {
        if ($secret === '') {
            throw new InvalidSignatureException('No Geoto webhook secret configured. Set GEOTO_WEBHOOK_SECRET.');
        }

        if ($header === null || $header === '') {
            throw new InvalidSignatureException('Missing '.self::HEADER.' header.');
        }

        $parts = [];
        foreach (explode(',', $header) as $part) {
            [$name, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            $parts[$name][] = $value;
        }

        $timestamp = $parts['t'][0] ?? '';
        $signatures = $parts['v1'] ?? [];

        if (! ctype_digit($timestamp) || $signatures === []) {
            throw new InvalidSignatureException('Malformed '.self::HEADER.' header.');
        }

        if ($tolerance > 0 && abs(($now ?? time()) - (int) $timestamp) > $tolerance) {
            throw new InvalidSignatureException('Webhook timestamp is outside the tolerance window.');
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return;
            }
        }

        throw new InvalidSignatureException('Webhook signature does not match.');
    }
}
