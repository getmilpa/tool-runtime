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

use Milpa\ToolRuntime\Attributes\Param;
use Milpa\ToolRuntime\Attributes\Tool;
use Milpa\ToolRuntime\SchemaValidator;
use Milpa\ToolRuntime\ToolRegistry;
use Milpa\ToolRuntime\ToolScanner;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Verifies Wave A schema validation and clamp parity (greenhouse decisions/0650):
 * - Nullable #[Tool] params accept null instead of rejecting it.
 * - #[Param(clamp: [min, max])] and positional #[Tool(clamps: ...)] actually clamp numeric inputs.
 * - #[Param(default: ...)] propagates into inputSchema.
 * - Union types and nested object properties/required validate recursively.
 */
final class WaveASchemaAndClampTest extends TestCase
{
    public function testNullableScannedParamAcceptsNullAndValidStringButRejectsWrongType(): void
    {
        $registry = new ToolRegistry(new NullLogger());
        $scanner = new ToolScanner($registry);
        $scanner->scan(new class () {
            #[Tool('wave_nullable', 'Accepts nullable note')]
            public function run(?string $note): array
            {
                return ['note' => $note];
            }
        });

        $nullResult = $registry->call('wave_nullable', ['note' => null]);
        $this->assertTrue($nullResult->success);
        $this->assertSame(['note' => null], $nullResult->data);

        $strResult = $registry->call('wave_nullable', ['note' => 'ok']);
        $this->assertTrue($strResult->success);
        $this->assertSame(['note' => 'ok'], $strResult->data);

        $badResult = $registry->call('wave_nullable', ['note' => 123]);
        $this->assertFalse($badResult->success);
    }

    public function testParamClampClampsOutOfRangeValuesInsteadOfRejectingAndRejectsNonNumeric(): void
    {
        $registry = new ToolRegistry(new NullLogger());
        $scanner = new ToolScanner($registry);
        $scanner->scan(new class () {
            #[Tool('wave_search', 'Clamps limit')]
            public function search(
                #[Param('Result limit', clamp: [1, 100])]
                int $limit = 20,
            ): array {
                return ['limit' => $limit];
            }
        });

        $high = $registry->call('wave_search', ['limit' => 500]);
        $this->assertTrue($high->success);
        $this->assertSame(['limit' => 100], $high->data);

        $low = $registry->call('wave_search', ['limit' => -10]);
        $this->assertTrue($low->success);
        $this->assertSame(['limit' => 1], $low->data);

        $bad = $registry->call('wave_search', ['limit' => 'not-a-number']);
        $this->assertFalse($bad->success);
    }

    public function testToolAttributePositionalClampsClampNumericValues(): void
    {
        $registry = new ToolRegistry(new NullLogger());
        $scanner = new ToolScanner($registry);
        $scanner->scan(new class () {
            #[Tool('wave_positional_clamp', 'Clamps via Tool attribute', clamps: ['count' => [5, 25]])]
            public function run(int $count): array
            {
                return ['count' => $count];
            }
        });

        $result = $registry->call('wave_positional_clamp', ['count' => 999]);
        $this->assertTrue($result->success);
        $this->assertSame(['count' => 25], $result->data);
    }

    public function testParamAttributeDefaultPropagatesToInputSchema(): void
    {
        $registry = new ToolRegistry(new NullLogger());
        $scanner = new ToolScanner($registry);
        $scanner->scan(new class () {
            #[Tool('wave_default', 'Uses Param default')]
            public function run(
                #[Param('Locale', default: 'es')]
                string $locale,
            ): array {
                return ['locale' => $locale];
            }
        });

        $def = $registry->getDefinition('wave_default');
        $this->assertNotNull($def);
        $this->assertSame('es', $def->inputSchema['properties']['locale']['default']);
    }

    public function testUnionTypesAndNestedObjectPropertiesAreValidated(): void
    {
        $validator = new SchemaValidator();
        $schema = [
            'type' => 'object',
            'properties' => [
                'tag' => ['type' => ['string', 'null']],
                'filter' => [
                    'type' => 'object',
                    'required' => ['status'],
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['open', 'closed']],
                        'limit' => ['type' => 'integer', 'minimum' => 1],
                    ],
                ],
            ],
        ];

        $this->assertTrue($validator->validate(['tag' => null, 'filter' => ['status' => 'open', 'limit' => 5]], $schema)->valid);
        $this->assertTrue($validator->validate(['tag' => 'vip', 'filter' => ['status' => 'closed']], $schema)->valid);
        $this->assertFalse($validator->validate(['tag' => 42], $schema)->valid);
        $this->assertFalse($validator->validate(['filter' => []], $schema)->valid);
        $this->assertFalse($validator->validate(['filter' => ['status' => 'invalid']], $schema)->valid);
        $this->assertFalse($validator->validate(['filter' => ['status' => 'open', 'limit' => 0]], $schema)->valid);
    }
}
