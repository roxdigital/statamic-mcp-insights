<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Sinks;

interface Sink
{
    /**
     * Persist or forward one record. Throwing is allowed; the caller reports
     * the failure and carries on, so a broken sink never breaks an MCP call.
     *
     * @param  array<string, mixed>  $record
     */
    public function write(array $record): void;
}
