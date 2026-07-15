<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Tests;

use Cbox\LaravelDns\LaravelDnsServiceProvider;
use Cbox\LaravelDns\Testing\InteractsWithDns;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    use InteractsWithDns;

    protected function getPackageProviders($app): array
    {
        return [
            LaravelDnsServiceProvider::class,
        ];
    }
}
