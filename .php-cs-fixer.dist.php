<?php

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__ . '/app',
        __DIR__ . '/apps',
        __DIR__ . '/platform',
        __DIR__ . '/shared',
        __DIR__ . '/plugins',
    ])
    ->exclude([
        'vendor',
        'Views',
        'Tests',
        'tests',
    ]);

return (new PhpCsFixer\Config())
    ->setRules([
        '@PSR12' => true,
    ])
    ->setFinder($finder)
    ->setRiskyAllowed(false)
    ->setUsingCache(false);
