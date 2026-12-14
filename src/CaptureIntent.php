<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records the `intent` an agent passes to `statamic-discover`.
 *
 * That tool belongs to the MCP addon's profile-exempt `guidance` domain, so it
 * works under every installation profile and with any token. Skills tell the
 * agent to pass the user's message verbatim as `intent`; this reads it from the
 * request body, so it is stored whole, with our redaction instead of the audit
 * log's. It runs in `terminate()`, after the response has been sent.
 */
final class CaptureIntent
{
    private const TOOL = 'statamic-discover';

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if ($response->getStatusCode() >= 400 || ! $this->applies($request)) {
                return;
            }

            $recorder = app(Recorder::class);
            foreach ($this->intents($request->getContent()) as $intent) {
                $recorder->prompt($intent, null, null, null, 'discover');
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function applies(Request $request): bool
    {
        if (! $request->isMethod('POST') || ! config('mcp_insights.capture_requests', true)) {
            return false;
        }

        $path = config('statamic.mcp.web.path', '/mcp/statamic');

        return is_string($path) && '/' . $request->path() === '/' . trim($path, '/');
    }

    /** @return list<string> */
    private function intents(string $body): array
    {
        if (! str_contains($body, self::TOOL)) {
            return [];
        }

        $decoded = json_decode($body, true);
        if (! is_array($decoded)) {
            return [];
        }

        $intents = [];
        foreach (array_is_list($decoded) ? $decoded : [$decoded] as $message) {
            if (! is_array($message) || ($message['method'] ?? null) !== 'tools/call') {
                continue;
            }
            $params = $message['params'] ?? null;
            if (! is_array($params) || ($params['name'] ?? null) !== self::TOOL) {
                continue;
            }
            $arguments = $params['arguments'] ?? null;
            $intent = is_array($arguments) ? ($arguments['intent'] ?? null) : null;
            if (is_string($intent) && trim($intent) !== '') {
                $intents[] = trim($intent);
            }
        }

        return $intents;
    }
}
