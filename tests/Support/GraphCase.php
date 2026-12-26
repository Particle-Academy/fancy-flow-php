<?php

declare(strict_types=1);

namespace FancyFlow\Tests\Support;

use FancyFlow\Capabilities\Capabilities;
use FancyFlow\Capabilities\LlmClient;
use FancyFlow\Capabilities\LlmRouteChoice;
use FancyFlow\Capabilities\LlmRouteRequest;
use FancyFlow\Capabilities\WorkflowResolver;
use FancyFlow\Engine\FlowRunner;
use FancyFlow\NodeKindRegistry;
use FancyFlow\Registry\Builtin;
use FancyFlow\Runtime\RunOptions;
use FancyFlow\Schema\FlowGraph;
use FancyFlow\Workflow;

final class GraphCase
{
    public static function run(array $input): array
    {
        $registry = Builtin::register(new NodeKindRegistry, withStructural: true);
        $resolver = new class($input['workflows'] ?? [], $registry) implements WorkflowResolver {
            public function __construct(private array $workflows, private NodeKindRegistry $registry) {}

            public function resolve(string $ref, ?int $version = null): ?FlowGraph
            {
                return isset($this->workflows[$ref])
                    ? Workflow::import($this->workflows[$ref], lenient: true, registry: $this->registry)->graph
                    : null;
            }
        };
        $client = new class($input['routeChoice'] ?? null) implements LlmClient {
            public function __construct(private ?array $choice) {}

            public function chooseRoute(LlmRouteRequest $request): LlmRouteChoice
            {
                return new LlmRouteChoice($this->choice['port'] ?? $request->routes[0]->port, $this->choice['reason'] ?? '');
            }
        };
        Capabilities::setWorkflowResolver($resolver);
        Capabilities::setLlmClient($client);
        try {
            $graph = Workflow::import($input['schema'], lenient: true, registry: $registry)->graph;
            $result = (new FlowRunner)->run($graph, Builtin::executors(),
                options: new RunOptions(initialInputs: $input['initialInputs'] ?? []));

            return $result->ok ? ['ok' => true, 'outputs' => $result->outputs] : ['ok' => false, 'error' => $result->error];
        } finally {
            Capabilities::setWorkflowResolver(null);
            Capabilities::setLlmClient(null);
        }
    }
}
