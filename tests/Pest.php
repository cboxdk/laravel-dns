<?php

declare(strict_types=1);

use Cbox\Dns\DomainConnect\ApplyRequest;
use Cbox\Dns\DomainConnect\ProviderSettings;
use Cbox\Dns\DomainConnect\Template;
use Cbox\Dns\DomainConnect\Zone;
use Cbox\LaravelDns\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

function domainConnectFixture(string $name): string
{
    $contents = file_get_contents(__DIR__.'/Fixtures/domain-connect/'.$name);

    if ($contents === false) {
        throw new RuntimeException("Missing the Domain Connect fixture [{$name}].");
    }

    return $contents;
}

function engageApplyRequest(): ApplyRequest
{
    return new ApplyRequest(
        Template::fromJson(domainConnectFixture('cbox.dk.engage-sending.json')),
        Zone::of('acme.example'),
        ['mx' => 'feedback-smtp.eu-west-1.amazonses.com', 'dkim' => 'MIGf'],
    );
}

function cloudflareSettings(): ProviderSettings
{
    return new ProviderSettings('cloudflare.com', 'Cloudflare', urlSyncUX: 'https://dc.cloudflare.example');
}
