<?php

$finder = (new PhpCsFixer\Finder())
    ->in([
        __DIR__ . '/src',
        __DIR__ . '/tests',
        __DIR__ . '/config',
        __DIR__ . '/public',
        __DIR__ . '/migrations',
    ])
    ->exclude([
        __DIR__ . '/var',
        __DIR__ . '/vendor',
    ]);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR12' => true,
        '@PHP84Migration' => true,
        'strict_param' => true,
        'declare_strict_types' => true,
        'array_syntax' => ['syntax' => 'short'],
        'binary_operator_spaces' => true,
        'cast_spaces' => true,
        'concat_space' => ['spacing' => 'one'],
        'function_typehint_space' => true,
        'is_null' => false,
        'logical_operators' => true,
        'method_argument_space' => true,
        'no_alias_functions' => true,
        'no_trailing_whitespace' => true,
        'no_trailing_whitespace_in_comment' => true,
        'return_type_declaration' => ['space_before' => 'none'],
        'single_line_throw' => false,
        'standardize_increment' => true,
        'ternary_operator_spaces' => true,
        'trailing_comma_in_multiline' => true,
        'unary_operator_spaces' => true,
        'visibility_required' => true,
    ])
    ->setFinder($finder);
