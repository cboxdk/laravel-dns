<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Commands;

use Cbox\Dns\DomainConnect\DomainConnect;
use Cbox\Dns\DomainConnect\Template;
use Illuminate\Console\Command;
use RuntimeException;

class DomainConnectDiscoverCommand extends Command
{
    protected $signature = 'dns:domain-connect:discover {name : The domain or host to discover} {--template= : Path to a template JSON to check support for}';

    protected $description = 'Discover whether a domain\'s DNS provider speaks Domain Connect';

    public function handle(): int
    {
        /** @var string $name */
        $name = $this->argument('name');

        /** @var string|null $templatePath */
        $templatePath = $this->option('template');

        try {
            $template = null;

            if ($templatePath !== null) {
                $json = is_file($templatePath) && is_readable($templatePath) ? file_get_contents($templatePath) : false;

                if ($json === false) {
                    $this->components->error("Cannot read the template file [{$templatePath}].");

                    return self::FAILURE;
                }

                $template = Template::fromJson($json);
            }

            // Resolved here, not injected, so a rejected signing key is an error line.
            $discovery = $this->laravel->make(DomainConnect::class)->discover($name, $template);
        } catch (RuntimeException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $settings = $discovery->settings;

        $this->components->twoColumnDetail('Zone', $discovery->zone->apex);
        $this->components->twoColumnDetail('Host', $discovery->zone->host === '' ? '-' : $discovery->zone->host);
        $this->components->twoColumnDetail('Provider', $settings->providerName ?? '-');
        $this->components->twoColumnDetail('Sync URL', $settings->urlSyncUX ?? '-');
        $this->components->twoColumnDetail('API URL', $settings->urlAPI ?? '-');
        $this->components->twoColumnDetail('Supported', match ($discovery->supported) {
            true => '<fg=green>yes</>',
            false => '<fg=red>no</>',
            null => '<fg=gray>unknown</>',
        });

        return $discovery->isAvailable() ? self::SUCCESS : self::FAILURE;
    }
}
