<?php

declare(strict_types=1);

return [
    /*
    | Master switch. Off registers nothing: no tool, no observer.
    */
    'enabled' => env('MCP_INSIGHTS_ENABLED', true),

    /*
    | Identifies this installation in every record. Defaults to the app.url host.
    */
    'site' => env('MCP_INSIGHTS_SITE'),

    /*
    | Per-site privacy switch for user text. When false nothing the user wrote
    | is collected: the `statamic-discover` intent is ignored and the optional
    | tool is not registered. Execution metadata is still recorded.
    */
    'capture_requests' => env('MCP_INSIGHTS_CAPTURE_REQUESTS', true),

    /*
    | Also register the `statamic-insights` tool (action `log_request`). Off by
    | default: the intent of `statamic-discover` already carries the prompt, on
    | every installation profile and with every token. The tool only works on
    | the `operator` profile and needs the `insights:read` scope.
    */
    'tool' => env('MCP_INSIGHTS_TOOL', false),

    /*
    | Record execution metadata from the addon's lifecycle events.
    | Only terminal events are kept by default (no `execution.started`).
    */
    'capture_executions' => env('MCP_INSIGHTS_CAPTURE_EXECUTIONS', true),
    'execution_events' => [
        'execution.completed',
        'execution.failed',
        'execution.denied',
        'execution.replayed',
    ],

    /*
    | Where records go: `file`, `database`, `stream`, `http`, or your own class
    | implementing RoxDigital\McpInsights\Sinks\Sink.
    |   file      JSON lines under storage/statamic-mcp-insights/ (default)
    |   database  table `mcp_insights` (run `php artisan migrate`)
    |   stream    JSON lines to php://stderr (see `stream` below)
    |   http      signed POST to your collector (see `http` below)
    */
    'sink' => env('MCP_INSIGHTS_SINK', 'file'),

    'stream' => [
        'target' => env('MCP_INSIGHTS_STREAM', 'php://stderr'),
    ],

    'database' => [
        'connection' => env('MCP_INSIGHTS_DB_CONNECTION'), // default connection
        'table' => 'mcp_insights',
    ],

    'file' => [
        'path' => env('MCP_INSIGHTS_FILE_PATH'), // default: storage_path('statamic-mcp-insights')
    ],

    'http' => [
        'url' => env('MCP_INSIGHTS_URL'),
        // Shared secret: the body is signed as `X-Insights-Signature: sha256=<hmac>`.
        'secret' => env('MCP_INSIGHTS_SECRET'),
        'timeout' => 3,
    ],

    /*
    | What happens to the user's text before it is stored.
    */
    'prompt' => [
        'max_length' => 4000,
        'redact' => true,
        // Extra regular expressions to blank out, on top of the built-in ones
        // (emails, bearer/basic tokens, card-like numbers, common API key shapes).
        'redact_patterns' => [],
    ],
];
