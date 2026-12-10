<?php

namespace Geoto\Laravel\Tests;

use Geoto\Laravel\GeotoServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [GeotoServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('geoto.retry_delay', 0);
        $app['config']->set('geoto.webhooks.secret', 'whsec_test');
    }

    /** @return array<string, mixed> */
    protected function address(array $overrides = []): array
    {
        return [
            'straat' => 'Kalverstraat',
            'huisnummer' => 1,
            'toevoeging' => 'A',
            'postcode' => '1012NX',
            'woonplaats' => 'Amsterdam',
            'gemeente' => 'Amsterdam',
            'provincie' => 'Noord-Holland',
            'land' => 'Nederland',
            'lat' => 52.3731,
            'lng' => 4.8926,
            'bag' => [
                'verblijfsobject_id' => '0363010000000001',
                'nummeraanduiding_id' => '0363200000000001',
                'object_type' => 'verblijfsobject',
            ],
            ...$overrides,
        ];
    }
}
