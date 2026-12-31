<?php

declare(strict_types=1);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@Symfony' => true,
        '@Symfony:risky' => true,
        'declare_strict_types' => true,
        'native_function_invocation' => false,
    ])
    ->setFinder(
        PhpCsFixer\Finder::create()->in([__DIR__.'/demo', __DIR__.'/src', __DIR__.'/tests', __DIR__.'/translations'])
    )
;
