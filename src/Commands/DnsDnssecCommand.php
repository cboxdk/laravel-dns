<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Commands;

use Cbox\Dns\Dns;
use Cbox\Dns\Dnssec\Enums\ValidationStatus;
use Cbox\Dns\Dnssec\ValidationResult;
use Illuminate\Console\Command;

class DnsDnssecCommand extends Command
{
    protected $signature = 'dns:dnssec {domain : The zone to validate the DNSSEC chain for}';

    protected $description = 'Validate a zone\'s DNSSEC authentication chain from the root down';

    public function handle(Dns $dns): int
    {
        /** @var string $domain */
        $domain = $this->argument('domain');

        $result = $dns->dnssec()->validate($domain);

        $this->components->twoColumnDetail('Zone', "<fg=cyan>{$result->target}</>");
        $this->components->twoColumnDetail('Status', $this->badge($result));
        $this->components->twoColumnDetail('Reason', "<fg=gray>{$result->reason}</>");

        // Only a proven-Bogus chain is a failure. Insecure is a legitimate,
        // authenticated "this zone is unsigned" — not an error.
        return $result->isBogus() ? self::FAILURE : self::SUCCESS;
    }

    private function badge(ValidationResult $result): string
    {
        return match ($result->status) {
            ValidationStatus::Secure => '<fg=green;options=bold>SECURE</>',
            ValidationStatus::Insecure => '<fg=yellow>INSECURE</>',
            ValidationStatus::Bogus => '<fg=red;options=bold>BOGUS</>',
        };
    }
}
