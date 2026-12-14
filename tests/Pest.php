<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature (smoke) tests boot the Laravel application. Unit tests run on plain
| PHPUnit: domain and application code must not need the framework.
|
*/

pest()->extend(Tests\TestCase::class)->in('Feature');
