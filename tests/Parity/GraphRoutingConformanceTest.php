<?php

declare(strict_types=1);

use FancyFlow\Tests\Support\GraphCase;
use ParticleAcademy\Conformance\Conformance;

$root = getenv('FANCY_FLOW_ROUTING_CONFORMANCE_ROOT');
$ids = ['0043-router-object-routes', '0044-router-host-decision', '0045-subflow-unmapped-output', '0046-subflow-unmapped-stream', '0047-subflow-unmapped-both'];
$rows = array_values(array_filter(Conformance::cases('flow/graph-runs', $root ?: null),
    static fn (array $row): bool => in_array($row['id'], $ids, true)));

it('requires every new shared routing row without copying its expected value', function () use ($rows, $ids): void {
    expect(array_column($rows, 'id'))->toBe($ids);
});
foreach ($rows as $row) {
    it($row['id'], function () use ($row): void {
        expect(GraphCase::run($row['input']))->toEqual($row['expected']);
    });
    if (isset($row['input']['workflows'])) {
        it($row['id'].': removing workflows fails its shared answer', function () use ($row): void {
            $input = $row['input'];
            unset($input['workflows']);
            expect(Conformance::equals(GraphCase::run($input), $row['expected']))->toBeFalse();
        });
    }
    if ($row['id'] === '0044-router-host-decision') {
        foreach (['missing', 'port', 'reason'] as $fault) {
            it('0044: a '.$fault.' routeChoice change fails its shared answer', function () use ($row, $fault): void {
                $input = $row['input'];
                if ($fault === 'missing') {
                    unset($input['routeChoice']);
                } elseif ($fault === 'port') {
                    $input['routeChoice']['port'] = 'billing';
                } else {
                    $input['routeChoice']['reason'] = 'altered host reason';
                }
                expect(Conformance::equals(GraphCase::run($input), $row['expected']))->toBeFalse();
            });
        }
    }
}
