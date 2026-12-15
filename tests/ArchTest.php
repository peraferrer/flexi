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
    ->ignoring([App\Domain\Shared\Exception\DomainRuleViolation::class]);

arch('env() is only read inside config/')
    ->expect('env')
    ->not->toBeUsedIn('App');

arch('domain ports are interfaces')
    ->expect(App\Domain\Plan\PlanCatalog::class)
    ->toBeInterface();

arch('business rule violations extend the domain base exception')
    ->expect('App\\Domain\\*\\Exception')
    ->classes()
    ->toExtend(App\Domain\Shared\Exception\DomainRuleViolation::class)
    ->ignoring('App\\Domain\\Shared\\Exception');

arch('each module owns its error codes: modules do not use other modules\' error enums')
    ->expect('App\Domain\Booking')
    ->not->toUse([App\Domain\Customer\CustomerError::class, App\Domain\Room\RoomError::class])
    ->and('App\Domain\Customer')
    ->not->toUse([App\Domain\Booking\BookingError::class, App\Domain\Room\RoomError::class])
    ->and('App\Domain\Room')
    ->not->toUse([App\Domain\Booking\BookingError::class, App\Domain\Customer\CustomerError::class]);

test('every module error enum (*Error) implements ErrorCode', function (): void {
    $files = glob(__DIR__.'/../src/Domain/*/*Error.php') ?: [];

    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        $module = basename(dirname($file));
        $enum = 'App\\Domain\\'.$module.'\\'.basename($file, '.php');

        expect(enum_exists($enum))->toBeTrue("{$enum} must be an enum")
            ->and(is_subclass_of($enum, App\Domain\Shared\Exception\ErrorCode::class))
            ->toBeTrue("{$enum} must implement ErrorCode");
    }
});

arch('the Api facade does not depend on Laravel (D27)')
    ->expect(App\Api::class)
    ->not->toUse('Illuminate');

arch('no domain module depends on the Plan module: it sits on top of them (D80)')
    ->expect('App\\Domain\\Booking')->not->toUse('App\\Domain\\Plan')
    ->and('App\\Domain\\Room')->not->toUse('App\\Domain\\Plan')
    ->and('App\\Domain\\Customer')->not->toUse('App\\Domain\\Plan')
    ->and('App\\Domain\\Shared')->not->toUse('App\\Domain\\Plan');

test('assumed vendor clients autoload from external/ (D89)', function (): void {
    expect(interface_exists(PayFlow\PayFlowClient::class))->toBeTrue()
        ->and(interface_exists(Mailer\Mailer::class))->toBeTrue();
});

arch('only Infrastructure uses the vendor clients of PayFlow and Mailer (D89)')
    ->expect('App\\Domain')->not->toUse(['PayFlow', 'Mailer'])
    ->and('App\\Application')->not->toUse(['PayFlow', 'Mailer'])
    ->and(App\Api::class)->not->toUse(['PayFlow', 'Mailer']);
