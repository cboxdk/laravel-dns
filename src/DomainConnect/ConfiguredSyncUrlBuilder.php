<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\DomainConnect;

use Cbox\Dns\DomainConnect\ApplyRequest;
use Cbox\Dns\DomainConnect\Contracts\Signer;
use Cbox\Dns\DomainConnect\ProviderSettings;
use Cbox\Dns\DomainConnect\SyncUrlBuilder;
use RuntimeException;

/**
 * A {@see SyncUrlBuilder} that only builds apply URLs for templates published
 * under the configured service-provider id, so the app never signs a request
 * on behalf of another provider's template.
 */
class ConfiguredSyncUrlBuilder extends SyncUrlBuilder
{
    public function __construct(
        Signer $signer,
        string $keyHost,
        private readonly ?string $providerId,
    ) {
        parent::__construct($signer, $keyHost);
    }

    public function build(ApplyRequest $request, ProviderSettings $settings): string
    {
        if ($this->providerId === null) {
            throw new RuntimeException('Building a Domain Connect apply URL needs DNS_DOMAIN_CONNECT_PROVIDER_ID');
        }

        $templateProvider = $request->template->providerId;

        if ($templateProvider !== $this->providerId) {
            throw new RuntimeException("The template belongs to provider [{$templateProvider}], not the configured DNS_DOMAIN_CONNECT_PROVIDER_ID [{$this->providerId}]");
        }

        return parent::build($request, $settings);
    }
}
