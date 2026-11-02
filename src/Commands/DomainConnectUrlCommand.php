<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Commands;

use Cbox\Dns\DomainConnect\ApplyRequest;
use Cbox\Dns\DomainConnect\DomainConnect;
use Cbox\Dns\DomainConnect\Template;
use Illuminate\Console\Command;
use RuntimeException;

class DomainConnectUrlCommand extends Command
{
    protected $signature = 'dns:domain-connect:url
        {template : Path to template JSON}
        {name : The domain or host to apply the template to}
        {--var=* : A template variable as name=value}
        {--group=* : A template group id to apply}
        {--redirect= : Where the provider sends the user back to}
        {--state= : An opaque value echoed on the redirect}';

    protected $description = 'Build a signed Domain Connect synchronous apply URL';

    public function handle(): int
    {
        /** @var string $templatePath */
        $templatePath = $this->argument('template');

        /** @var string $name */
        $name = $this->argument('name');

        /** @var list<string> $rawVars */
        $rawVars = $this->option('var');

        /** @var list<string> $groups */
        $groups = $this->option('group');

        /** @var string|null $redirect */
        $redirect = $this->option('redirect');

        /** @var string|null $state */
        $state = $this->option('state');

        $variables = [];

        foreach ($rawVars as $entry) {
            $pair = explode('=', $entry, 2);

            if (count($pair) !== 2 || $pair[0] === '') {
                $this->components->error("Malformed --var [{$entry}]: expected name=value.");

                return self::FAILURE;
            }

            $variables[$pair[0]] = $pair[1];
        }

        $json = is_file($templatePath) && is_readable($templatePath) ? file_get_contents($templatePath) : false;

        if ($json === false) {
            $this->components->error("Cannot read the template file [{$templatePath}].");

            return self::FAILURE;
        }

        try {
            // Resolved here, not injected, so a rejected signing key is an error line.
            $domainConnect = $this->laravel->make(DomainConnect::class);
            $template = Template::fromJson($json);
            $discovery = $domainConnect->discover($name, $template);

            if (! $discovery->isAvailable() || $discovery->settings === null) {
                $this->components->error("{$name}: the DNS provider does not offer the synchronous flow.");

                return self::FAILURE;
            }

            $url = $domainConnect->applyUrl(
                new ApplyRequest($template, $discovery->zone, $variables, $groups, $redirect, $state),
                $discovery->settings,
            );
        } catch (RuntimeException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->line($url);

        return self::SUCCESS;
    }
}
