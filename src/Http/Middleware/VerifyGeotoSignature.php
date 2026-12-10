<?php

namespace Geoto\Laravel\Http\Middleware;

use Closure;
use Geoto\Laravel\Exceptions\InvalidSignatureException;
use Geoto\Laravel\Webhooks\WebhookSignature;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects requests whose Geoto-Signature does not match GEOTO_WEBHOOK_SECRET.
 * Alias: geoto.webhook
 */
class VerifyGeotoSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            WebhookSignature::verify(
                $request->getContent(),
                $request->header(WebhookSignature::HEADER),
                (string) config('geoto.webhooks.secret'),
                (int) config('geoto.webhooks.tolerance', 300),
            );
        } catch (InvalidSignatureException $e) {
            abort(401, $e->getMessage());
        }

        return $next($request);
    }
}
