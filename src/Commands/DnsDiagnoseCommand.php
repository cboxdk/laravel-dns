<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Commands;

use Cbox\Dns\Diagnostics\Enums\Severity;
use Cbox\Dns\Diagnostics\Finding;
use Cbox\Dns\Dns;
use Illuminate\Console\Command;

class DnsDiagnoseCommand extends Command
{
    protected $signature = 'dns:diagnose {domain : The domain to run the diagnostics catalog against}';

    protected $description = 'Run intoDNS/MxToolbox-style diagnostics against a domain';

    public function handle(Dns $dns): int
    {
        /** @var string $domain */
        $domain = $this->argument('domain');

        $report = $dns->diagnose($domain);

        if ($report->findings === []) {
            $this->components->info("No findings for {$domain}.");

            return self::SUCCESS;
        }

        foreach ($report->byCategory() as $category => $findings) {
            $this->newLine();
            $this->line("<fg=white;options=bold>{$category}</>");

            foreach ($findings as $finding) {
                $this->components->twoColumnDetail(
                    "  {$finding->message}",
                    $this->badge($finding),
                );
            }
        }

        $this->newLine();

        if ($report->hasErrors()) {
            $this->components->error("{$domain} has DNS configuration errors.");

            return self::FAILURE;
        }

        $this->components->info($report->passed()
            ? "{$domain} passed with a clean bill of health."
            : "{$domain} has warnings but no errors.");

        return self::SUCCESS;
    }

    private function badge(Finding $finding): string
    {
        return match ($finding->severity) {
            Severity::Error => '<fg=red;options=bold>ERROR</>',
            Severity::Warning => '<fg=yellow>WARNING</>',
            Severity::Info => '<fg=green>INFO</>',
        };
    }
}
