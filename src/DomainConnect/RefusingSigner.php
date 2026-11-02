<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\DomainConnect;

use Cbox\Dns\DomainConnect\Contracts\Signer;
use RuntimeException;

/**
 * Bound as the signer when no private key is configured: discovery and record
 * checks still work, but building a signed apply URL fails loudly instead of
 * producing an unsigned one.
 */
class RefusingSigner implements Signer
{
    public function sign(string $query): never
    {
        throw new RuntimeException('Domain Connect signing needs DNS_DOMAIN_CONNECT_PRIVATE_KEY');
    }
}
