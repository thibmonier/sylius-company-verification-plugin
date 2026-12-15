<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPublicMethodParameterRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withSkip([
        __DIR__ . '/tests/TestApplication',
        // Public API and BC for extenders: a patch release must not change signatures.
        RemoveUnusedPublicMethodParameterRector::class,
        // Public API and BC for extenders: readonly classes change inheritance and mutation rules, not for a patch release.
        ReadOnlyClassRector::class,
        // Doctrine-hydrated entity: readonly properties are rewritten by the ORM, a behaviour risk for a patch release.
        ReadOnlyPropertyRector::class => [__DIR__ . '/src/Entity/CompanyVerification.php'],
    ])
    ->withPhpSets()
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        earlyReturn: true,
    );
