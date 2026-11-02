<?php

declare(strict_types=1);

use Cbox\LaravelDns\Facades\DomainConnect;

it('resolves the front door and the facade proxies it', function (): void {
    expect(DomainConnect::getFacadeRoot())->toBe(app(Cbox\Dns\DomainConnect\DomainConnect::class))
        ->and(DomainConnect::outcome(['error' => 'access_denied'])->succeeded())->toBeFalse();
});
