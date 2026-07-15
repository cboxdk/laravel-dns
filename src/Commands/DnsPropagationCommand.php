<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Commands;

use Cbox\Dns\Dns;
use Cbox\Dns\Enums\RecordType;
use Cbox\Dns\Propagation\PropagationReport;
use Cbox\Dns\Propagation\PropagationStatus;
use Cbox\Dns\Propagation\ResolverResult;
use Illuminate\Console\Command;

class DnsPropagationCommand extends Command
{
    protected $signature = 'dns:propagation
        {host : The record name to check}
        {type : The record type (A, AAAA, MX, TXT, …)}
        {zone : The authoritative zone the record belongs to}
        {--all : Query the full named public-resolver registry}';

    protected $description = 'Compare a record across public resolvers against its authoritative answer';

    public function handle(Dns $dns): int
    {
        /** @var string $host */
        $host = $this->argument('host');

        /** @var string $rawType */
        $rawType = $this->argument('type');

        /** @var string $zone */
        $zone = $this->argument('zone');

        $type = RecordType::tryFrom(strtoupper($rawType));

        if ($type === null) {
            $this->components->error("Unknown record type '{$rawType}'.");

            return self::FAILURE;
        }

        $report = $this->option('all') === true
            ? $dns->checkPropagationAcrossProviders($host, $type, $zone)
            : $dns->checkPropagation($host, $type, $zone);

        $authoritative = $report->authoritativeValues === []
            ? '—'
            : implode(', ', $report->authoritativeValues);

        $this->components->twoColumnDetail('Authoritative', "<fg=cyan>{$authoritative}</>");
        $this->newLine();

        $this->table(
            ['Resolver', 'Provider', 'Values', 'State'],
            array_map(static fn (ResolverResult $r): array => [
                $r->nameserver,
                $r->label ?? '—',
                $r->values === [] ? '—' : implode(', ', $r->values),
                $r->agrees ? '<fg=green>agree</>' : '<fg=yellow>pending</>',
            ], $report->results),
        );

        $this->newLine();
        $this->components->twoColumnDetail('Overall', $this->badge($report));

        return $report->status === PropagationStatus::Misconfigured ? self::FAILURE : self::SUCCESS;
    }

    private function badge(PropagationReport $report): string
    {
        return match ($report->status) {
            PropagationStatus::Propagated => '<fg=green;options=bold>PROPAGATED</>',
            PropagationStatus::Pending => '<fg=yellow>PENDING</>',
            PropagationStatus::Misconfigured => '<fg=red;options=bold>MISCONFIGURED</>',
        };
    }
}
