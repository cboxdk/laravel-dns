<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Tests\Fixtures;

use Cbox\LaravelDns\Testing\InteractsWithDns;
use Orchestra\Testbench\TestCase;

/**
 * A composition site so PHPStan analyses the {@see InteractsWithDns} trait (a
 * trait is only analysed where it is used). Mirrors how a host application wires
 * the trait into its own Testbench-based `TestCase`.
 */
class InteractsWithDnsFixture extends TestCase
{
    use InteractsWithDns;
}
