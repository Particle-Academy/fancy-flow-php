<?php

declare(strict_types=1);

use FancyFlow\NodeKindRegistry;
use FancyFlow\Nodes\Support\Expr;
use FancyFlow\Nodes\Support\UnresolvedPolicy;
use FancyFlow\Registry\Builtin;

/**
 * An `example` is copied verbatim, by people and by agents. One that the engine
 * cannot evaluate gives the node null and reports nothing, which is how three of
 * three agents building the same workflow sent a tool no arguments.
 *
 * @return array<string, array{string}>
 */
function catalogueExpressionExamples(): array
{
    $found = [];
    $walk = function (array $fields, string $kind) use (&$walk, &$found): void {
        foreach ($fields as $field) {
            if (($field['type'] ?? null) === 'expression' && isset($field['example'])) {
                $found["{$kind}.{$field['key']}"] = [$field['example']];
            }
            $walk($field['fields'] ?? [], $kind);
        }
    };

    foreach (Builtin::register(new NodeKindRegistry, withStructural: true)->all() as $kind) {
        $walk($kind->toArray()['configSchema'] ?? [], $kind->name);
    }

    return $found;
}

it('evaluates every expression example in the catalogue', function (string $example) {
    $payload = array_fill_keys(['active', 'kind', 'users', 'first', 'user', 'question', 'message', 'summary', 'task'], 'value');

    // Throws UnresolvedPathException when the example is not a path the engine resolves.
    expect(Expr::evaluate($example, ['in' => $payload], UnresolvedPolicy::Throw))->not->toBeNull();
})->with(catalogueExpressionExamples());

it('finds the examples it claims to check', function () {
    expect(catalogueExpressionExamples())->toHaveKeys([
        '@particle-academy/tool_use.args',
        '@particle-academy/transform.expression',
        '@particle-academy/transform.value',
    ]);
});
