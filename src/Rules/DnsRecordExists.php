<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Rules;

use Cbox\Dns\Dns;
use Cbox\Dns\Enums\RecordType;
use Cbox\Dns\Exceptions\DnsException;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Passes when the value (a hostname) resolves at least one record of the given
 * type. Good for validating that a user-supplied mail domain actually publishes
 * MX records, that an apex points somewhere (A/AAAA), and so on.
 *
 *     $request->validate([
 *         'mail_domain' => ['required', new DnsRecordExists(RecordType::MX)],
 *     ]);
 */
readonly class DnsRecordExists implements ValidationRule
{
    public function __construct(
        private RecordType $type = RecordType::A,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('The :attribute must be a valid hostname.');

            return;
        }

        try {
            $response = app(Dns::class)->lookup($value, $this->type);
        } catch (DnsException) {
            $fail("The :attribute could not be resolved for a {$this->type->value} record.");

            return;
        }

        if ($response->isEmpty()) {
            $fail("The :attribute has no {$this->type->value} record.");
        }
    }
}
