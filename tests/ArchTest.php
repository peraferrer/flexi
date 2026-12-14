<?php

declare(strict_types=1);

arch('php preset: no debug helpers, no deprecated functions')->preset()->php();

arch('security preset: no eval, weak hashing, unsafe functions')->preset()->security();

arch('all application code uses strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('domain is framework-agnostic')
    ->expect('App\Domain')
    ->not->toUse(['Illuminate', 'App\Application', 'App\Infrastructure']);

arch('application layer does not depend on infrastructure or framework')
    ->expect('App\Application')
    ->not->toUse(['Illuminate', 'App\Infrastructure']);

arch('domain and application classes are final')
    ->expect(['App\Domain', 'App\Application'])
    ->classes()
    ->toBeFinal()
    ->ignoring(['App\Domain\Contracts']);

arch('env() is only read inside config/')
    ->expect('env')
    ->not->toBeUsedIn('App');

arch('domain ports are interfaces')
    ->expect(App\Domain\Customer\PlanCatalog::class)
    ->toBeInterface();
