<?php

namespace Geoto\Laravel\Rules;

use Closure;
use Geoto\Laravel\Exceptions\AddressNotFoundException;
use Geoto\Laravel\Exceptions\GeotoException;
use Geoto\Laravel\Exceptions\MissingApiKeyException;
use Geoto\Laravel\Geoto;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

/**
 * Validates that postcode + huisnummer (+ toevoeging) is an existing BAG address.
 * Put it on the huisnummer field:
 *
 *   'postcode'   => ['required', 'string'],
 *   'huisnummer' => ['required', 'integer', new DutchAddress],
 *   'toevoeging' => ['nullable', 'string'],
 *
 * Successful lookups are cached (config geoto.cache), so the controller can
 * call Geoto::address() again without paying twice.
 */
class DutchAddress implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    protected array $data = [];

    protected ?bool $failOpen = null;

    public function __construct(
        protected string $postcodeField = 'postcode',
        protected ?string $toevoegingField = 'toevoeging',
    ) {}

    /**
     * Fail validation when Geoto cannot be reached, instead of letting the input pass.
     */
    public function strict(): static
    {
        $this->failOpen = false;

        return $this;
    }

    /** @param array<string, mixed> $data */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $postcode = Arr::get($this->data, $this->siblingKey($attribute, $this->postcodeField));
        $toevoeging = $this->toevoegingField !== null
            ? Arr::get($this->data, $this->siblingKey($attribute, $this->toevoegingField))
            : null;

        if (! is_scalar($postcode) || ! preg_match('/^\s*[1-9][0-9]{3}\s*[A-Za-z]{2}\s*$/', (string) $postcode)) {
            $fail('geoto::validation.postcode')->translate();

            return;
        }

        if (! is_numeric($value) || (int) $value < 1 || (int) $value > 99999) {
            $fail('geoto::validation.huisnummer')->translate();

            return;
        }

        try {
            app(Geoto::class)->address((string) $postcode, (int) $value, is_scalar($toevoeging) ? (string) $toevoeging : null);
        } catch (AddressNotFoundException) {
            $fail('geoto::validation.address_not_found')->translate();
        } catch (MissingApiKeyException $e) {
            throw $e;
        } catch (GeotoException $e) {
            report($e);

            if (! ($this->failOpen ?? (bool) config('geoto.validation.fail_open', true))) {
                $fail('geoto::validation.unavailable')->translate();
            }
        }
    }

    /**
     * Resolve a sibling field for nested/array input: with the rule on
     * "addresses.3.huisnummer", "postcode" becomes "addresses.3.postcode".
     */
    protected function siblingKey(string $attribute, string $field): string
    {
        $position = strrpos($attribute, '.');

        return $position === false || str_contains($field, '.')
            ? $field
            : substr($attribute, 0, $position + 1).$field;
    }
}
