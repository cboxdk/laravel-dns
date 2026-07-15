<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Commands;

use Cbox\Dns\Dns;
use Cbox\Dns\Enums\RecordType;
use Cbox\Dns\ValueObjects\DnsRecord;
use Illuminate\Console\Command;

class DnsLookupCommand extends Command
{
    protected $signature = 'dns:lookup {host : The name to look up} {type=A : The record type (A, AAAA, MX, TXT, …)}';

    protected $description = 'Look up DNS records for a host';

    public function handle(Dns $dns): int
    {
        /** @var string $host */
        $host = $this->argument('host');

        /** @var string $rawType */
        $rawType = $this->argument('type');

        $type = RecordType::tryFrom(strtoupper($rawType));

        if ($type === null) {
            $this->components->error("Unknown record type '{$rawType}'.");

            return self::FAILURE;
        }

        $response = $dns->lookup($host, $type);

        if ($response->isEmpty()) {
            $this->components->warn("No {$type->value} records for {$host} (rcode: {$response->rcode->name}).");

            return self::SUCCESS;
        }

        $this->table(
            ['Name', 'Type', 'TTL', 'Priority', 'Value'],
            array_map(static fn (DnsRecord $r): array => [
                $r->name,
                $r->type->value,
                (string) $r->ttl,
                $r->priority === null ? '—' : (string) $r->priority,
                $r->value,
            ], $response->records),
        );

        return self::SUCCESS;
    }
}
