<?php

declare(strict_types=1);

use Rector\CodingStyle\Rector\Catch_\CatchExceptionNameMatchingTypeRector;
use Rector\CodingStyle\Rector\Use_\SeparateMultiUseImportsRector;
use Rector\Config\RectorConfig;
use RectorLaravel\Set\LaravelSetList;

return RectorConfig::configure()
    ->withPaths([__DIR__.'/src', __DIR__.'/tests', __DIR__.'/config', __DIR__.'/routes'])
    ->withPhpSets(php83: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        codingStyle: true, // includes the former (deprecated) earlyReturn set
    )
    ->withSets([LaravelSetList::LARAVEL_130])
    ->withSkip([
        // Catch variables keep domain names ($rejected, $unknown) instead of the exception type's.
        CatchExceptionNameMatchingTypeRector::class,
        // Splitting the skeleton's `use HasFactory, Notifiable` drops its @use generic (D71 removes it).
        SeparateMultiUseImportsRector::class => [__DIR__.'/src/Models/User.php'],
    ]);
