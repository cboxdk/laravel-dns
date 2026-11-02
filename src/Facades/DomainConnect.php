<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * Facade over the configured {@see \Cbox\Dns\DomainConnect\DomainConnect} front
 * door — resolved from the container, so it uses the transport, signer, key host
 * and provider id set in `config/dns.php`.
 *
 * @method static \Cbox\Dns\DomainConnect\Discovery discover(string $name, \Cbox\Dns\DomainConnect\Template|null $template = null)
 * @method static string applyUrl(\Cbox\Dns\DomainConnect\ApplyRequest $request, \Cbox\Dns\DomainConnect\ProviderSettings $settings)
 * @method static \Cbox\Dns\DomainConnect\RecordSet recordSet(\Cbox\Dns\DomainConnect\Template $template, \Cbox\Dns\DomainConnect\Zone $zone, array<string, string> $variables, list<string> $groupIds = [])
 * @method static \Cbox\Dns\Diagnostics\Report check(\Cbox\Dns\DomainConnect\RecordSet $set)
 * @method static \Cbox\Dns\DomainConnect\ApplyOutcome outcome(array<string, mixed> $query)
 *
 * @see \Cbox\Dns\DomainConnect\DomainConnect
 */
class DomainConnect extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Cbox\Dns\DomainConnect\DomainConnect::class;
    }
}
