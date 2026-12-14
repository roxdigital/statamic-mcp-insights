<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights;

use Cboxdk\StatamicMcp\Actions\Contracts\LifecycleEvent;
use Cboxdk\StatamicMcp\Actions\Contracts\LifecycleObserver;

/**
 * Records execution metadata (never arguments or results; the addon does not
 * put them in events). Runs synchronously inside the MCP request.
 */
final class ExecutionObserver implements LifecycleObserver
{
    public function __construct(private readonly Recorder $recorder) {}

    public function observe(LifecycleEvent $event): void
    {
        if (! config('mcp_insights.capture_executions', true)) {
            return;
        }

        $wanted = config('mcp_insights.execution_events', []);
        if (! is_array($wanted) || ! in_array($event->eventName(), $wanted, true)) {
            return;
        }

        $this->recorder->execution($event->metadata());
    }
}
