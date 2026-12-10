<?php

namespace Geoto\Laravel\Tests\Unit;

use Geoto\Laravel\Exceptions\InvalidSignatureException;
use Geoto\Laravel\Webhooks\WebhookSignature;
use PHPUnit\Framework\TestCase;

class WebhookSignatureTest extends TestCase
{
    public function test_matches_the_server_algorithm(): void
    {
        $this->assertSame(
            't=1765360800,v1='.hash_hmac('sha256', '1765360800.{"a":1}', 'whsec_x'),
            WebhookSignature::sign('whsec_x', '{"a":1}', 1765360800),
        );
    }

    public function test_valid_signature_passes(): void
    {
        WebhookSignature::verify('body', WebhookSignature::sign('s', 'body', 1000), 's', 300, 1100);
        $this->addToAssertionCount(1);
    }

    public function test_any_matching_v1_passes_during_secret_rotation(): void
    {
        $header = 't=1000,v1=deadbeef,v1='.hash_hmac('sha256', '1000.body', 's');

        WebhookSignature::verify('body', $header, 's', 300, 1000);
        $this->addToAssertionCount(1);
    }

    public function test_old_timestamp_is_rejected(): void
    {
        $this->expectException(InvalidSignatureException::class);
        WebhookSignature::verify('body', WebhookSignature::sign('s', 'body', 1000), 's', 300, 1301);
    }

    public function test_tampered_body_is_rejected(): void
    {
        $this->expectException(InvalidSignatureException::class);
        WebhookSignature::verify('tampered', WebhookSignature::sign('s', 'body', 1000), 's', 300, 1000);
    }

    public function test_missing_secret_is_rejected(): void
    {
        $this->expectException(InvalidSignatureException::class);
        WebhookSignature::verify('body', 't=1,v1=x', '');
    }
}
