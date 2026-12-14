<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Sinks;

use Illuminate\Support\Facades\Http;

/**
 * Posts each record to a collector after the response has been sent, so the
 * MCP call never waits on the network. A failed post is reported and dropped.
 */
final class HttpSink implements Sink
{
    public function __construct(
        private readonly string $url,
        private readonly string $secret,
        private readonly int $timeout = 3,
    ) {}

    public static function make(): self
    {
        $url = config('mcp_insights.http.url');
        $secret = config('mcp_insights.http.secret');
        if (! is_string($url) || $url === '' || ! is_string($secret) || $secret === '') {
            throw new \LogicException('mcp_insights.http.url and mcp_insights.http.secret are required for HttpSink.');
        }
        if (! str_starts_with(strtolower($url), 'https://')) {
            throw new \LogicException('mcp_insights.http.url must be an https:// URL: records contain user text.');
        }
        $timeout = config('mcp_insights.http.timeout', 3);

        return new self($url, $secret, is_int($timeout) ? $timeout : 3);
    }

    public function write(array $record): void
    {
        $body = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $signature = 'sha256=' . hash_hmac('sha256', $body, $this->secret);

        app()->terminating(function () use ($body, $signature): void {
            try {
                Http::timeout($this->timeout)
                    ->withHeaders(['X-Insights-Signature' => $signature])
                    ->withBody($body, 'application/json')
                    ->post($this->url);
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}
