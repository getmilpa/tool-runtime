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

namespace Milpa\ToolRuntime;

use Milpa\Events\InterceptionSlot;
use Milpa\Interfaces\Event\DeclaredEvents;
use Milpa\Interfaces\Event\MilpaEventDispatcherInterface;
use Milpa\ToolRuntime\Contracts\ToolContext;
use Milpa\ToolRuntime\Events\ToolExecutedEvent;
use Milpa\ToolRuntime\Events\ToolExecutingEvent;
use Milpa\ToolRuntime\Events\ToolFailedEvent;
use Milpa\ToolRuntime\Events\ToolRuntimeEvents;
use Psr\Log\LoggerInterface;
use Milpa\Interfaces\Tooling\ToolRegistryInterface;
use Milpa\ValueObjects\Tooling\ToolOptions;
use Milpa\ToolRuntime\RateLimiting\RateLimiterInterface;
use Milpa\ToolRuntime\Exceptions\ToolAlreadyRegisteredException;

/**
 * Enhanced Tool Registry with security, validation, and observability.
 *
 * Pipeline: resolve → validate → authorize → execute → audit
 *
 * Features:
 * - Token estimation for LLM context management
 * - Tool filtering by category and scopes
 * - Budget-aware tool selection
 */
class ToolRegistry implements ToolRegistryInterface
{
    /** @var array<string, ToolDefinition> */
    private array $tools = [];

    private SchemaValidator $validator;
    private PolicyGate $policyGate;
    private ConfirmationTokenStore $confirmationStore;
    private ToolAuditLogger $auditLogger;
    private TokenEstimator $tokenEstimator;
    private LoggerInterface $logger;
    private ?RateLimiterInterface $rateLimiter = null;
    private ?MilpaEventDispatcherInterface $dispatcher;

    /**
     * @param LoggerInterface                    $logger     PSR-3 logger for internal debug/warning output
     * @param MilpaEventDispatcherInterface|null $dispatcher Optional event dispatcher (tool-runtime 0.5,
     *                                                       event-driven retrofit — {@see
     *                                                       \Milpa\ToolRuntime\Verification\HumanVerifier}
     *                                                       pattern). `null` (the default) preserves
     *                                                       today's behavior EXACTLY: no `tool.executing`
     *                                                       interception point exists, so nothing can ever
     *                                                       short-circuit or veto a call, and audit logging
     *                                                       (via {@see ToolAuditLogger}) still fires on
     *                                                       every path — {@see call()} invokes the audit
     *                                                       listener methods directly when no dispatcher is
     *                                                       wired, so "no dispatcher" never means "no audit
     *                                                       trail". When a dispatcher IS supplied, this
     *                                                       constructor subscribes the internal
     *                                                       {@see ToolAuditLogger} to `tool.executed` /
     *                                                       `tool.failed` exactly like any other plugin
     *                                                       listener would — see the README's cache-plugin
     *                                                       recipe for how a third party hooks the same
     *                                                       `tool.executing` seam.
     */
    public function __construct(LoggerInterface $logger, ?MilpaEventDispatcherInterface $dispatcher = null)
    {
        $this->logger = $logger;
        $this->dispatcher = $dispatcher;

        // The events this registry dispatches, declared where the dispatcher enters the package
        // (greenhouse decisions/0228). A dispatcher that cannot hold declarations is asked nothing.
        if ($dispatcher instanceof DeclaredEvents) {
            $dispatcher->declare(...ToolRuntimeEvents::forRegistry());
        }
        $this->validator = new SchemaValidator();
        $this->policyGate = new PolicyGate();
        $this->confirmationStore = new ConfirmationTokenStore();
        $this->auditLogger = new ToolAuditLogger($logger);
        $this->tokenEstimator = new TokenEstimator();

        $this->dispatcher?->subscribe(ToolRuntimeEvents::TOOL_EXECUTED, $this->auditLogger->onToolExecuted(...));
        $this->dispatcher?->subscribe(ToolRuntimeEvents::TOOL_FAILED, $this->auditLogger->onToolFailed(...));
    }

    /**
     * Register a tool.
     *
     * @throws ToolAlreadyRegisteredException if tool name already exists
     */
    public function register(
        string $name,
        string $description,
        array $inputSchema,
        callable $callback,
        ?ToolOptions $options = null
    ): void {
        if (isset($this->tools[$name])) {
            throw new ToolAlreadyRegisteredException($name);
        }

        $options ??= new ToolOptions();

        $this->tools[$name] = new ToolDefinition(
            name: $name,
            description: $description,
            inputSchema: $inputSchema,
            callback: $callback,
            scopes: $options->scopes,
            mutating: $options->mutating,
            requiresConfirmation: $options->requiresConfirmation,
            timeout: $options->timeout ?? 30,
            clamps: $options->clamps,
            version: $options->version,
            outputSchema: $options->outputSchema
        );

    }

    /**
     * Get all tools as plain-array summaries, for LLM/MCP exposure.
     *
     * This is the wire shape: a JSON-serializable summary per tool (no callback, no internal
     * state) — exactly what an MCP `tools/list` response or a token-budget report needs. It is
     * NOT the internal {@see ToolDefinition} object; use {@see getToolDefinitions()} when you
     * need the typed VO (e.g. its `->callback` or `->mutating`).
     *
     * Renamed from `getTools()` in tool-runtime 0.2 — the old name was easy to confuse with a
     * `list<ToolDefinition>` getter (which `ToolDefinition` existing internally invited), and a
     * caller assuming `->name` on these entries got a silent `null` instead of a type error.
     *
     * @return list<array{name: string, description: string, inputSchema: array<string, mixed>, version?: string, outputSchema?: array<string, mixed>}>
     */
    public function getToolSummaries(): array
    {
        $list = [];
        foreach ($this->tools as $name => $tool) {
            $entry = [
                'name' => $name,
                'description' => $tool->description,
                'inputSchema' => !empty($tool->inputSchema)
                    ? $this->jsonSafeSchema($tool->inputSchema)
                    : ['type' => 'object'],
            ];
            if ($tool->version !== null) {
                $entry['version'] = $tool->version;
            }
            if ($tool->outputSchema !== null) {
                $entry['outputSchema'] = $this->jsonSafeSchema($tool->outputSchema);
            }
            $list[] = $entry;
        }
        return $list;
    }

    /**
     * Make a schema array safe for `json_encode()` on the wire.
     *
     * JSON Schema requires `properties` to be an object, but a tool with zero parameters
     * stores it as an empty PHP array — which `json_encode()` emits as `[]`, and a strict
     * MCP host rejects. The internal representation stays an array (the validator iterates
     * it); only this transport-facing copy swaps an empty `properties` for an object.
     *
     * @param array<string, mixed> $schema
     *
     * @return array<string, mixed>
     */
    private function jsonSafeSchema(array $schema): array
    {
        if (isset($schema['properties']) && $schema['properties'] === []) {
            $schema['properties'] = new \stdClass();
        }
        return $schema;
    }

    /**
     * Get all registered tools as their typed {@see ToolDefinition} value objects.
     *
     * Unlike {@see getToolSummaries()}, this exposes the full internal VO — including
     * `->callback` and `->mutating` — for consumers that need more than the LLM/MCP wire shape
     * (e.g. building an alternate registry, introspecting tool metadata). Registration order is
     * preserved.
     *
     * @return list<ToolDefinition>
     */
    public function getToolDefinitions(): array
    {
        return array_values($this->tools);
    }

    /**
     * Get tools filtered by scopes.
     *
     * @param array<string> $scopes Required scopes
     *
     * @return array<array{name: string, description: string, inputSchema: array<mixed>}>
     */
    public function getToolsByScopes(array $scopes): array
    {
        $list = [];
        foreach ($this->tools as $name => $tool) {
            // Include tool if any of its scopes match
            if (empty($tool->scopes) || !empty(array_intersect($tool->scopes, $scopes))) {
                $list[] = [
                    'name' => $name,
                    'description' => $tool->description,
                    'inputSchema' => $tool->inputSchema,
                ];
            }
        }
        return $list;
    }

    /**
     * Get tools filtered by name prefix (category).
     *
     * @param string $prefix Tool name prefix (e.g., "list_", "admin_")
     *
     * @return array<array{name: string, description: string, inputSchema: array<mixed>}>
     */
    public function getToolsByPrefix(string $prefix): array
    {
        $list = [];
        foreach ($this->tools as $name => $tool) {
            if (str_starts_with($name, $prefix)) {
                $list[] = [
                    'name' => $name,
                    'description' => $tool->description,
                    'inputSchema' => $tool->inputSchema,
                ];
            }
        }
        return $list;
    }

    /**
     * Get tools that fit within token budget for a model.
     *
     * @param string             $model         Model identifier (e.g., "gpt-4", "claude-3-sonnet")
     * @param array<string>|null $priorityTools Tools to include first (by name)
     *
     * @return array{tools: array<array<mixed>>, excluded: array<string>, tokens_used: int, budget: int}
     */
    public function getToolsWithinBudget(string $model, ?array $priorityTools = null): array
    {
        $allTools = $this->getToolSummaries();

        // If priority tools specified, reorder to put them first
        if ($priorityTools !== null) {
            $prioritized = [];
            $others = [];

            foreach ($allTools as $tool) {
                if (in_array($tool['name'], $priorityTools, true)) {
                    $prioritized[] = $tool;
                } else {
                    $others[] = $tool;
                }
            }

            $allTools = array_merge($prioritized, $others);
        }

        $result = $this->tokenEstimator->selectToolsWithinBudget($allTools, $model);

        if (!empty($result['excluded'])) {
            $this->logger->warning(
                "[ToolRegistry] Token budget exceeded. Excluded " . count($result['excluded']) . " tools: " .
                implode(', ', array_slice($result['excluded'], 0, 5)) .
                (count($result['excluded']) > 5 ? '...' : '')
            );
        }

        return [
            'tools' => $result['selected'],
            'excluded' => $result['excluded'],
            'tokens_used' => $result['tokens_used'],
            'budget' => $result['budget'],
        ];
    }

    /**
     * Get token usage report for current tools.
     */
    public function getTokenUsageReport(string $model = 'gpt-4'): string
    {
        return $this->tokenEstimator->getUsageReport($this->getToolSummaries(), $model);
    }

    /**
     * Estimate tokens for current tools.
     *
     * @return array{total: int, per_tool: array<string, int>}
     */
    public function estimateTokens(): array
    {
        return $this->tokenEstimator->estimateToolsTokens($this->getToolSummaries());
    }

    /**
     * Check if tools fit within budget for a model.
     *
     * @return array{fits: bool, used: int, budget: int, percent: float, overflow: int, model_limit: int}
     */
    public function checkTokenBudget(string $model): array
    {
        return $this->tokenEstimator->checkToolBudget($this->getToolSummaries(), $model);
    }

    /**
     * Get the token estimator for direct use.
     */
    public function getTokenEstimator(): TokenEstimator
    {
        return $this->tokenEstimator;
    }

    /**
     * Build the runtime metadata array attached to every ToolResult.
     *
     * Replaces the former ToolMeta value object (meta is now a plain array on the
     * canonical ToolResult).
     *
     * @return array<string, mixed>
     */
    private function buildMeta(string $name, int $tookMs, ToolContext $ctx): array
    {
        return [
            'tool' => $name,
            'took_ms' => $tookMs,
            'request_id' => $ctx->request_id,
            'channel' => $ctx->channel,
            'principal' => $ctx->principal,
        ];
    }

    /**
     * Call a tool with full pipeline.
     *
     * @param string               $name Tool name
     * @param array<string, mixed> $args Arguments
     * @param ToolContext|null     $ctx  Execution context (defaults to CLI)
     *
     * @return ToolResult
     */
    public function call(string $name, array $args, ?ToolContext $ctx = null): ToolResult
    {
        return $this->executeWith(
            $name,
            $args,
            $ctx,
            static function (ToolDefinition $tool, array $validatedArgs, ToolContext $resolvedCtx): mixed {
                if (!$tool->callback instanceof \Milpa\ToolRuntime\Contracts\ContextualToolHandler) {
                    $validatedArgs['_ctx'] = $resolvedCtx;
                }

                return $tool->callback instanceof \Milpa\ToolRuntime\Contracts\ContextualToolHandler
                    ? ($tool->callback)($validatedArgs, $resolvedCtx)
                    : call_user_func($tool->callback, $validatedArgs);
            },
        );
    }

    /**
     * Execute a registered tool through the single pre-dispatch pipeline (resolve, undeclared
     * `confirm_token` extraction, clamps, schema validation, policy authorization, rate limit,
     * plan mode, confirmation consumption, and `tool.executing` interception) before invoking
     * `$executor`.
     *
     * @param string                                                             $name     Tool name
     * @param array<string, mixed>                                               $args     Tool arguments
     * @param ToolContext|null                                                   $ctx      Execution context (defaults to CLI context)
     * @param \Closure(ToolDefinition, array<string, mixed>, ToolContext): mixed $executor Custom executor receiving validated arguments
     */
    public function executeWith(string $name, array $args, ?ToolContext $ctx, \Closure $executor): ToolResult
    {
        $startTime = hrtime(true);
        $ctx = $ctx ?? ToolContext::cli();

        // 1. Resolve tool
        if (!isset($this->tools[$name])) {
            return ToolResult::error(
                "Tool not found: {$name}",
                null,
                $this->buildMeta($name, 0, $ctx) + ['code' => ToolResult::TOOL_NOT_FOUND]
            );
        }

        $tool = $this->tools[$name];

        // 1.5 Separate undeclared confirmation token before schema validation so closed schemas
        // (`additionalProperties: false`) never reject the runtime's own confirmation metadata.
        $confirmToken = $this->extractConfirmationToken($tool, $ctx, $args);

        // 2. Apply declared clamps before schema range validation so #[Param(clamp: ...)] and
        // #[Tool(clamps: ...)] clamp out-of-range numeric values instead of failing hard on
        // minimum/maximum, while non-numeric inputs stay untouched and still fail type validation
        // (greenhouse decisions/0650).
        if (!empty($tool->clamps)) {
            $args = $this->validator->applyClamps($args, $tool->clamps);
        }

        // Validate args
        if (!empty($tool->inputSchema)) {
            $validationResult = $this->validator->validate($args, $tool->inputSchema);
            if (!$validationResult->valid) {
                $this->auditLogger->logValidationFailure($ctx, $name, $validationResult->errors);
                return ToolResult::error(
                    $validationResult->getErrorMessage(),
                    null,
                    $this->buildMeta($name, $this->elapsed($startTime), $ctx) + ['code' => ToolResult::VALIDATION_ERROR]
                );
            }
        }

        // 3. Authorize
        // DEBUG: Log scope info
        $this->logger->debug("[ToolRegistry] Authorizing {$name} for principal={$ctx->principal}, channel={$ctx->channel}");
        $this->logger->debug("[ToolRegistry] Tool scopes required: " . implode(', ', $tool->scopes ?: ['(none)']));
        $this->logger->debug("[ToolRegistry] Context scopes: " . implode(', ', $ctx->scopes ?: ['(none)']));

        $authResult = $this->policyGate->authorize($ctx, $tool, $args);
        $this->logger->debug("[ToolRegistry] Auth result: " . ($authResult->allowed ? 'ALLOWED' : 'DENIED: ' . ($authResult->reason ?? 'unknown')));

        if (!$authResult->allowed) {
            $this->auditLogger->logAuthFailure($ctx, $name, $authResult->reason ?? 'Unauthorized');
            return ToolResult::error(
                $authResult->reason ?? 'Unauthorized',
                null,
                $this->buildMeta($name, $this->elapsed($startTime), $ctx) + ['code' => ToolResult::FORBIDDEN]
            );
        }

        // 3.25 Rate limiting (if configured)
        if ($this->rateLimiter !== null) {
            $rateLimitKey = "{$ctx->channel}:{$ctx->principal}:{$name}";
            $cost = $tool->mutating ? 5 : 1;  // Mutating ops cost more

            $rateLimitResult = $this->rateLimiter->consume($rateLimitKey, $cost);

            if (!$rateLimitResult->allowed) {
                $took_ms = $this->elapsed($startTime);
                $this->auditLogger->log($ctx, $name, $args, false, ToolResult::RATE_LIMITED, $took_ms);
                return ToolResult::error(
                    $rateLimitResult->reason ?? 'Rate limit exceeded',
                    null,
                    $this->buildMeta($name, $took_ms, $ctx) + [
                        'code' => ToolResult::RATE_LIMITED,
                        'retry_after_seconds' => $rateLimitResult->retryAfterSeconds,
                    ]
                );
            }
        }

        // 3.5 Plan mode: return plan without executing
        // Plan mode validates and authorizes but does NOT execute the tool callback.
        // This allows preview of what would happen without side effects.
        if ($ctx->isPlanMode()) {
            $requiresConfirmation = $this->policyGate->requiresConfirmation($ctx, $tool);

            $this->logger->debug("[ToolRegistry] Plan mode for {$name} - returning plan without execution");

            return ToolResult::success([
                'plan' => [
                    'tool' => $name,
                    'mutating' => $tool->mutating,
                    'requires_confirmation' => $requiresConfirmation,
                    'scopes_required' => $tool->scopes,
                    'timeout' => $tool->timeout,
                    'args' => $args,  // Los args ya validados y clampeados
                ],
            ], null, $this->buildMeta($name, $this->elapsed($startTime), $ctx));
        }

        // 4. Check confirmation for destructive ops
        if ($this->policyGate->requiresConfirmation($ctx, $tool)) {
            $providedToken = $confirmToken ?? ($args['confirm_token'] ?? null);
            // Check if confirm_token provided
            if (!is_string($providedToken) || $providedToken === '') {
                // First call - return confirmation request
                $summary = $this->buildActionSummary($name, $args);
                $createdToken = $this->confirmationStore->create($name, $args, $summary);
                return new ToolResult(
                    true,
                    [
                        'requires_confirmation' => true,
                        'confirm_token' => $createdToken->token,
                        'action_summary' => $createdToken->actionSummary,
                        'expires_at' => $createdToken->expiresAt->format(\DateTimeInterface::ATOM),
                    ],
                    $createdToken->actionSummary,
                    null,
                    $this->buildMeta($name, $this->elapsed($startTime), $ctx) + [
                        'type' => 'confirmation',
                        'requires_confirmation' => true,
                    ]
                );
            }

            // Second call - validate token
            unset($args['confirm_token']); // Remove token from args if it was declared in schema

            $originalArgs = $this->confirmationStore->consume($providedToken, $name);
            if ($originalArgs === null) {
                return ToolResult::error(
                    'Invalid or expired confirmation token',
                    null,
                    $this->buildMeta($name, $this->elapsed($startTime), $ctx) + ['code' => ToolResult::VALIDATION_ERROR]
                );
            }
            // Use original args (ignore any modifications in second call)
            $args = $originalArgs;
        }

        // 5. THE ANCHOR (tool-runtime 0.5, event-driven retrofit, security-critical — do NOT move
        // this earlier). Every gate above — resolve, validate/clamp, PolicyGate::authorize(),
        // rate-limiting, and the confirm-gate — has ALREADY run and ALREADY passed by this line.
        // Only now does a `tool.executing` listener (e.g. a cache plugin) get a turn to answer on
        // the tool's behalf. Dispatching this any earlier would let a cache short-circuit stand in
        // for authorization — an auth bypass, not a cache. See
        // docs/superpowers/specs/2026-07-08-event-driven-familia-design.md §tool-runtime 0.5.
        $slot = new InterceptionSlot();
        $this->dispatcher?->dispatch(
            ToolRuntimeEvents::TOOL_EXECUTING,
            ['event' => new ToolExecutingEvent($name, $ctx, $args), 'slot' => $slot]
        );

        if ($slot->hasResult()) {
            // Short-circuit: a listener (e.g. cache) supplied a result — the tool's real callback
            // never runs. INVARIANT: a cache hit must still be visible to audit, so `tool.executed`
            // is always emitted here, marked cacheServed: true, before returning.
            $took_ms = $this->elapsed($startTime);
            $shortCircuited = $slot->getResult();
            $toolResult = $shortCircuited instanceof ToolResult
                ? $shortCircuited
                : ToolResult::success($shortCircuited, null, $this->buildMeta($name, $took_ms, $ctx));

            $this->emitExecuted(new ToolExecutedEvent($name, $ctx, $args, $toolResult, cacheServed: true));

            return $toolResult;
        }

        if ($slot->isStopped()) {
            // Pure veto: a listener stopped propagation without supplying a replacement result
            // (InterceptionSlot::stop() rather than shortCircuit()). The class never executes.
            $took_ms = $this->elapsed($startTime);

            return ToolResult::blocked('Tool execution vetoed by an event listener')
                ->withMeta($this->buildMeta($name, $took_ms, $ctx));
        }

        // 6. Execute
        try {
            // Track execution time for soft timeout enforcement
            $execStartTime = microtime(true);

            $result = $executor($tool, $args, $ctx);

            $executionTime = microtime(true) - $execStartTime;
            $timeoutSeconds = $tool->timeout;

            $took_ms = $this->elapsed($startTime);

            // Wrap raw result in ToolResult if callback doesn't return one
            if ($result instanceof ToolResult) {
                $toolResult = $result;
            } else {
                $toolResult = ToolResult::success($result, null, $this->buildMeta($name, $took_ms, $ctx));
            }

            // Soft timeout enforcement: add metadata if exceeded (the ToolAuditLogger listener
            // logs the warning off this metadata — see ToolAuditLogger::onToolExecuted()).
            if ($executionTime > $timeoutSeconds) {
                $toolResult = $toolResult->withMeta([
                    'timeout_exceeded' => true,
                    'execution_time' => round($executionTime, 3),
                    'timeout_limit' => $timeoutSeconds,
                ]);
            }

            // 7. Audit — via the `tool.executed` event (ToolAuditLogger is a listener as of
            // tool-runtime 0.5; see emitExecuted()).
            $this->emitExecuted(new ToolExecutedEvent($name, $ctx, $args, $toolResult, cacheServed: false));

            return $toolResult;

        } catch (\Throwable $e) {
            $took_ms = $this->elapsed($startTime);

            $this->logger->error("[ToolRegistry] {$name} threw exception: " . $e->getMessage());

            // Audit — via the `tool.failed` event (ToolAuditLogger is a listener as of
            // tool-runtime 0.5; see emitFailed()).
            $this->emitFailed(new ToolFailedEvent($name, $ctx, $args, $e, $took_ms));

            return ToolResult::error(
                $e->getMessage(),
                null,
                $this->buildMeta($name, $took_ms, $ctx) + ['code' => ToolResult::INTERNAL_ERROR]
            );
        }
    }

    /**
     * Extract an undeclared `confirm_token` before schema validation when confirmation is required,
     * keeping business schemas (`additionalProperties: false`) free of runtime confirmation metadata.
     *
     * @param array<string, mixed> $args
     */
    private function extractConfirmationToken(ToolDefinition $tool, ToolContext $ctx, array &$args): ?string
    {
        if (!$this->policyGate->requiresConfirmation($ctx, $tool)) {
            return null;
        }
        $declared = is_array($tool->inputSchema['properties'] ?? null)
            && array_key_exists('confirm_token', $tool->inputSchema['properties']);
        if ($declared || !isset($args['confirm_token']) || !is_string($args['confirm_token']) || $args['confirm_token'] === '') {
            return null;
        }
        $token = $args['confirm_token'];
        unset($args['confirm_token']);

        return $token;
    }

    /**
     * Emit `tool.executed`, guaranteeing the audit trail fires whether or not a dispatcher is
     * wired (tool-runtime 0.5).
     *
     * With a dispatcher: dispatches the event normally — {@see ToolAuditLogger} (subscribed in
     * {@see __construct()}) and any other listener react exactly like real subscribers. Without
     * one: calls {@see ToolAuditLogger::onToolExecuted()} directly, so "no dispatcher wired" still
     * means "audit logging still happens", matching the pre-0.5 behavior byte-for-byte.
     */
    private function emitExecuted(ToolExecutedEvent $event): void
    {
        if ($this->dispatcher !== null) {
            $this->dispatcher->dispatch(ToolRuntimeEvents::TOOL_EXECUTED, ['event' => $event]);
            return;
        }

        $this->auditLogger->onToolExecuted(ToolRuntimeEvents::TOOL_EXECUTED, ['event' => $event]);
    }

    /**
     * Emit `tool.failed` — see {@see emitExecuted()} for the no-dispatcher fallback rationale.
     */
    private function emitFailed(ToolFailedEvent $event): void
    {
        if ($this->dispatcher !== null) {
            $this->dispatcher->dispatch(ToolRuntimeEvents::TOOL_FAILED, ['event' => $event]);
            return;
        }

        $this->auditLogger->onToolFailed(ToolRuntimeEvents::TOOL_FAILED, ['event' => $event]);
    }

    /**
     * Check if a tool exists.
     */
    public function has(string $name): bool
    {
        return isset($this->tools[$name]);
    }

    /**
     * Get tool definition.
     */
    public function getDefinition(string $name): ?ToolDefinition
    {
        return $this->tools[$name] ?? null;
    }

    /**
     * Calculate elapsed time in milliseconds.
     */
    private function elapsed(int $startTime): int
    {
        return (int) ((hrtime(true) - $startTime) / 1_000_000);
    }

    /**
     * Build action summary for confirmation.
     *
     * @param array<string, mixed> $args
     */
    private function buildActionSummary(string $tool, array $args): string
    {
        $argsSummary = [];
        foreach ($args as $key => $value) {
            if (is_scalar($value)) {
                $argsSummary[] = "{$key}={$value}";
            }
        }
        return "{$tool}(" . implode(', ', array_slice($argsSummary, 0, 3)) . ")";
    }

    /**
     * ¿Hay un rate limiter conectado? Lectura pura para la inspección (ADR#13): permite marcar el
     * paso rate_limit como Skipped (no wired) en vez de Conditional cuando no hay limiter.
     */
    public function hasRateLimiter(): bool
    {
        return $this->rateLimiter !== null;
    }

    /**
     * ¿Hay un event dispatcher conectado? Lectura pura para la inspección (ADR#13): el anchor
     * tool.executing y sus ramas cache/veto son Skipped cuando no hay dispatcher.
     */
    public function hasDispatcher(): bool
    {
        return $this->dispatcher !== null;
    }

    /**
     * Get policy gate for customization.
     */
    public function getPolicyGate(): PolicyGate
    {
        return $this->policyGate;
    }

    /**
     * Get confirmation store for customization.
     */
    public function getConfirmationStore(): ConfirmationTokenStore
    {
        return $this->confirmationStore;
    }

    /**
     * Set the rate limiter for tool call throttling.
     */
    public function setRateLimiter(RateLimiterInterface $limiter): void
    {
        $this->rateLimiter = $limiter;
    }

    /**
     * Get the rate limiter if configured.
     */
    public function getRateLimiter(): ?RateLimiterInterface
    {
        return $this->rateLimiter;
    }
}
