<?php

/**
 * This file is part of Milpa ToolRuntime — the AI tool-execution runtime of the Milpa PHP framework.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/tool-runtime
 */

declare(strict_types=1);

namespace Milpa\ToolRuntime\Tests;

use Milpa\Eventing\EventDispatcher;
use Milpa\Events\InterceptionSlot;
use Milpa\ToolRuntime\Contracts\ToolContext;
use Milpa\ToolRuntime\Events\ToolRuntimeEvents;
use Milpa\ToolRuntime\ToolDefinition;
use Milpa\ToolRuntime\ToolRegistry;
use Milpa\ToolRuntime\ToolResult;
use Milpa\ValueObjects\Tooling\ToolOptions;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Verifies closed-schema confirmation-token separation and the unified `executeWith()` pre-dispatch
 * pipeline (schema validation, `tool.executing` veto/short-circuit, and open-schema positive control).
 */
final class ClosedSchemaConfirmationAndExecuteWithTest extends TestCase
{
    public function testConfirmationTokenWorksWithClosedSchemaWithoutRelaxingUnknownProperties(): void
    {
        $registry = new ToolRegistry(new NullLogger());
        $ran = [];
        $registry->register(
            'probe_mark',
            'Write a mark with closed schema and explicit confirmation.',
            [
                'type' => 'object',
                'properties' => [
                    'mark' => ['type' => 'string', 'enum' => ['A', 'B']],
                ],
                'required' => ['mark'],
                'additionalProperties' => false,
            ],
            static function (array $args) use (&$ran): array {
                $ran[] = $args['mark'];

                return ['ok' => true, 'mark' => $args['mark']];
            },
            new ToolOptions(scopes: ['probe:write'], mutating: true, requiresConfirmation: true),
        );

        $ctx = new ToolContext(principal: 'u1', channel: 'web', scopes: ['probe:write']);
        $first = $registry->call('probe_mark', ['mark' => 'A'], $ctx);
        self::assertTrue($first->success);
        self::assertTrue($first->data['requires_confirmation'] ?? false);
        self::assertIsString($first->data['confirm_token'] ?? null);
        self::assertSame([], $ran);

        // An unrelated unknown property is still rejected even when confirm_token is supplied.
        $rejected = $registry->call('probe_mark', [
            'mark' => 'A',
            'confirm_token' => $first->data['confirm_token'],
            'extra' => 'undeclared',
        ], $ctx);
        self::assertFalse($rejected->success);
        self::assertSame(ToolResult::VALIDATION_ERROR, $rejected->meta['code'] ?? null);
        self::assertSame([], $ran);

        // Clean second call with confirm_token passes closed schema and executes once.
        $second = $registry->call('probe_mark', [
            'mark' => 'A',
            'confirm_token' => $first->data['confirm_token'],
        ], $ctx);
        self::assertTrue($second->success, (string) $second->error);
        self::assertSame(['A'], $ran);
    }

    public function testExecuteWithEnforcesClosedSchemaAndToolExecutingVetoBeforeCustomExecutor(): void
    {
        $dispatcher = new EventDispatcher(new NullLogger());
        $veto = false;
        $shortCircuit = false;
        $dispatcher->subscribe(ToolRuntimeEvents::TOOL_EXECUTING, static function (string $name, array $payload) use (&$veto, &$shortCircuit): void {
            if (!($payload['slot'] ?? null) instanceof InterceptionSlot) {
                return;
            }
            if ($shortCircuit) {
                $payload['slot']->shortCircuit(['cached' => true]);
            } elseif ($veto) {
                $payload['slot']->stop();
            }
        });

        $registry = new ToolRegistry(new NullLogger(), $dispatcher);
        $registry->register(
            'closed_op',
            'Closed schema op.',
            [
                'type' => 'object',
                'properties' => ['mark' => ['type' => 'string']],
                'required' => ['mark'],
                'additionalProperties' => false,
            ],
            static fn (array $args): array => ['direct' => true],
            new ToolOptions(scopes: ['probe:write'], mutating: true),
        );
        $registry->register(
            'open_op',
            'Open schema op.',
            [
                'type' => 'object',
                'properties' => ['mark' => ['type' => 'string']],
                'required' => ['mark'],
                'additionalProperties' => true,
            ],
            static fn (array $args): array => ['direct' => true],
            new ToolOptions(scopes: ['probe:write'], mutating: true),
        );

        $ctx = new ToolContext(principal: 'u1', channel: 'cli', scopes: ['probe:write']);
        $executorCalls = 0;
        $executor = static function (ToolDefinition $tool, array $args) use (&$executorCalls): array {
            ++$executorCalls;

            return ['keys' => array_keys($args)];
        };

        // 1. Extra property rejected BEFORE custom executor runs.
        $extra = $registry->executeWith('closed_op', ['mark' => 'A', 'extra' => 'bad'], $ctx, $executor);
        self::assertFalse($extra->success);
        self::assertSame(ToolResult::VALIDATION_ERROR, $extra->meta['code'] ?? null);
        self::assertSame(0, $executorCalls);

        // 2. Open schema passes extra property through to custom executor.
        $open = $registry->executeWith('open_op', ['mark' => 'A', 'extra' => 'allowed'], $ctx, $executor);
        self::assertTrue($open->success, (string) $open->error);
        self::assertSame(['mark', 'extra'], $open->data['keys'] ?? null);
        self::assertSame(1, $executorCalls);

        // 3. `tool.executing` listener veto stops custom executor before running.
        $veto = true;
        $vetoed = $registry->executeWith('closed_op', ['mark' => 'A'], $ctx, $executor);
        self::assertFalse($vetoed->success);
        self::assertSame(1, $executorCalls);

        // 4. `tool.executing` short-circuit answers without invoking custom executor.
        $veto = false;
        $shortCircuit = true;
        $cached = $registry->executeWith('closed_op', ['mark' => 'A'], $ctx, $executor);
        self::assertTrue($cached->success);
        self::assertSame(['cached' => true], $cached->data);
        self::assertSame(1, $executorCalls);

        // 5. Without veto/short-circuit, valid closed call reaches custom executor.
        $shortCircuit = false;
        $ok = $registry->executeWith('closed_op', ['mark' => 'A'], $ctx, $executor);
        self::assertTrue($ok->success, (string) $ok->error);
        self::assertSame(2, $executorCalls);
    }
}
