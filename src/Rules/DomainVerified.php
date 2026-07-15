<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Rules;

use Cbox\Dns\Dns;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Passes when the value (a domain) publishes the expected challenge token in its
 * authoritative TXT record — a "prove you own this domain" form field. The token
 * is read straight from the zone's authoritative nameservers, never a recursive
 * cache, so a passing result is a genuine ownership proof.
 *
 *     $request->validate([
 *         'domain' => ['required', new DomainVerified($team->dns_token)],
 *     ]);
 */
readonly class DomainVerified implements ValidationRule
{
    public function __construct(
        private string $token,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('The :attribute must be a valid domain.');

            return;
        }

        if (! app(Dns::class)->verifyDomain($value, $this->token)) {
            $fail('Ownership of the :attribute could not be verified. Publish the challenge TXT record and try again.');
        }
    }
}
