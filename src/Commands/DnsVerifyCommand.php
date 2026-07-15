<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Commands;

use Cbox\Dns\Dns;
use Illuminate\Console\Command;

class DnsVerifyCommand extends Command
{
    protected $signature = 'dns:verify {domain : The domain to verify ownership of} {token : The expected challenge token}';

    protected $description = 'Verify domain ownership via its authoritative challenge TXT record';

    public function handle(Dns $dns): int
    {
        /** @var string $domain */
        $domain = $this->argument('domain');

        /** @var string $token */
        $token = $this->argument('token');

        $host = $dns->challengeHost($domain);

        $this->components->twoColumnDetail('Challenge host', "<fg=cyan>{$host}</>");
        $this->components->twoColumnDetail('Expected token', "<fg=gray>{$token}</>");

        $verified = $dns->verifyDomain($domain, $token);

        $this->components->twoColumnDetail(
            'Result',
            $verified ? '<fg=green>VERIFIED</>' : '<fg=red>NOT VERIFIED</>',
        );

        if (! $verified) {
            $this->newLine();
            $this->components->warn("Publish a TXT record at {$host} with the value above, then retry.");
        }

        return $verified ? self::SUCCESS : self::FAILURE;
    }
}
