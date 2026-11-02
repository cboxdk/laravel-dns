<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Commands;

use Cbox\Dns\Dns;
use Cbox\Dns\DomainConnect\PublicKeyRecords;
use Cbox\Dns\DomainConnect\Signers\OpenSslRs256Signer;
use Cbox\Dns\Enums\RecordType;
use Cbox\Dns\Exceptions\DnsException;
use Cbox\LaravelDns\Config\DnsConfig;
use Illuminate\Console\Command;
use RuntimeException;

class DomainConnectKeysCommand extends Command
{
    protected $signature = 'dns:domain-connect:keys
        {--verify : Read the live TXT at <key_host>.<domain> and compare}
        {--domain= : The syncPubKeyDomain, required with --verify}';

    protected $description = 'Print the Domain Connect public key TXT records, or verify the published ones';

    public function handle(DnsConfig $config, Dns $dns): int
    {
        $privateKey = $config->domainConnect->privateKey;

        if (! $config->domainConnect->canSign() || $privateKey === null) {
            $this->components->error('No signing key configured: set DNS_DOMAIN_CONNECT_PRIVATE_KEY.');

            return self::FAILURE;
        }

        // Hold the key to the signer's own rules (RSA, minimum size), so we never
        // print records for a key that could not sign an apply URL.
        try {
            new OpenSslRs256Signer($privateKey);
        } catch (RuntimeException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $key = openssl_pkey_get_private($privateKey);
        $details = $key === false ? false : openssl_pkey_get_details($key);
        $publicPem = $details === false ? null : ($details['key'] ?? null);

        if (! is_string($publicPem)) {
            $this->components->error('DNS_DOMAIN_CONNECT_PRIVATE_KEY is not a readable private key PEM.');

            return self::FAILURE;
        }

        try {
            $records = PublicKeyRecords::for($publicPem);
        } catch (DnsException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        if ($this->option('verify') !== true) {
            foreach ($records as $record) {
                $this->line($record);
            }

            return self::SUCCESS;
        }

        /** @var string|null $domain */
        $domain = $this->option('domain');

        if ($domain === null || $domain === '') {
            $this->components->error('--verify needs --domain (the syncPubKeyDomain).');

            return self::FAILURE;
        }

        $host = "{$config->domainConnect->keyHost}.{$domain}";

        try {
            $live = $dns->lookup($host, RecordType::TXT)->values();
        } catch (DnsException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->twoColumnDetail('Key host', "<fg=cyan>{$host}</>");
        $this->components->twoColumnDetail('Live records', (string) count($live));

        try {
            $matches = PublicKeyRecords::toPem($live) === PublicKeyRecords::toPem($records);
        } catch (DnsException $e) {
            $this->components->warn($e->getMessage());
            $matches = false;
        }

        $this->components->twoColumnDetail('Result', $matches ? '<fg=green>MATCH</>' : '<fg=red>MISMATCH</>');

        return $matches ? self::SUCCESS : self::FAILURE;
    }
}
