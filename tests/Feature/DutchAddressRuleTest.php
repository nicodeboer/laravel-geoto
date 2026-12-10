<?php

namespace Geoto\Laravel\Tests\Feature;

use Geoto\Laravel\Rules\DutchAddress;
use Geoto\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class DutchAddressRuleTest extends TestCase
{
    protected function validate(array $data, ?DutchAddress $rule = null): \Illuminate\Validation\Validator
    {
        return Validator::make($data, [
            'postcode' => ['required', 'string'],
            'huisnummer' => ['required', 'integer', $rule ?? new DutchAddress],
            'toevoeging' => ['nullable', 'string'],
        ]);
    }

    public function test_existing_address_passes_and_toevoeging_is_sent(): void
    {
        Http::fake(['*' => Http::response(['data' => $this->address()])]);

        $this->assertTrue($this->validate(['postcode' => '1012 NX', 'huisnummer' => '1', 'toevoeging' => 'A'])->passes());
        Http::assertSent(fn ($r) => $r['toevoeging'] === 'A' && $r['postcode'] === '1012NX');
    }

    public function test_unknown_address_fails_with_translated_message(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Address not found.'], 404)]);
        $this->app->setLocale('nl');

        $validator = $this->validate(['postcode' => '9999ZZ', 'huisnummer' => 1]);

        $this->assertTrue($validator->fails());
        $this->assertStringStartsWith('Dit adres bestaat niet', $validator->errors()->first('huisnummer'));
    }

    public function test_malformed_postcode_fails_without_calling_the_api(): void
    {
        Http::fake();

        $this->assertTrue($this->validate(['postcode' => '0123AB', 'huisnummer' => 1])->fails());
        Http::assertNothingSent();
    }

    public function test_outage_passes_by_default_and_fails_when_strict(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Insufficient balance.', 'error' => 'insufficient_balance'], 402)]);

        $this->assertTrue($this->validate(['postcode' => '1012NX', 'huisnummer' => 1])->passes());
        $this->assertTrue($this->validate(['postcode' => '1012NX', 'huisnummer' => 1], (new DutchAddress)->strict())->fails());
    }

    public function test_nested_fields_use_sibling_postcode(): void
    {
        Http::fake(['*' => Http::response(['data' => $this->address()])]);

        $validator = Validator::make(
            ['adressen' => [['postcode' => '1012NX', 'huisnummer' => 1], ['postcode' => '3511AA', 'huisnummer' => 5]]],
            ['adressen.*.huisnummer' => [new DutchAddress]],
        );

        $this->assertTrue($validator->passes());
        Http::assertSent(fn ($r) => $r['postcode'] === '3511AA' && $r['huisnummer'] === 5);
    }
}
