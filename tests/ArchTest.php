<?php

declare(strict_types=1);

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->each->not->toBeUsed();

arch('strict types are declared')
    ->expect('Cbox\LaravelDns')
    ->toUseStrictTypes();

arch('commands extend the console Command')
    ->expect('Cbox\LaravelDns\Commands')
    ->toExtend('Illuminate\Console\Command');

arch('rules implement the ValidationRule contract')
    ->expect('Cbox\LaravelDns\Rules')
    ->toImplement('Illuminate\Contracts\Validation\ValidationRule');
