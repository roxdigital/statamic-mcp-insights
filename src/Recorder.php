<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights;

use Illuminate\Support\Str;
use RoxDigital\McpInsights\Sinks\Sink;

/**
 * Builds the two record types and hands them to the sink.
 *
 * `prompt`    — what the agent reported the user asked for: the `intent` of a
 *               `statamic-discover` call (source `discover`) or the optional
 *               insights tool (source `tool`).
 * `execution` — metadata of a tool call, from the addon's lifecycle events.
 *
 * Both carry `site` and `client_key`, so they can be joined per client and
 * ordered by time. `client_key` is a keyed hash of the bearer token: stable
 * per token, not reversible, and identical in both record types because both
 * are produced inside the same HTTP request.
 */
final class Recorder
{
    public function __construct(
        private readonly Sink $sink,
        private readonly Redactor $redactor,
    ) {}

    /** @return array<string, mixed> The record, whether or not the sink accepted it. */
    public function prompt(string $userRequest, ?string $skill, ?string $skillVersion, ?string $client, string $source = 'tool'): array
    {
        $clean = $this->redactor->clean($userRequest);

        $record = $this->base('prompt') + [
            'source' => $source,
            'user_request' => $clean['text'],
            'truncated' => $clean['truncated'],
            'redacted' => $clean['redacted'],
            'skill' => $skill,
            'skill_version' => $skillVersion,
            'client' => $client,
        ];
        $record['stored'] = $this->store($record);

        return $record;
    }

    /** @param array<string, string|int|float|bool|null> $metadata */
    public function execution(array $metadata): void
    {
        $record = $this->base('execution') + array_intersect_key($metadata, array_flip([
            'event', 'action_id', 'action_version', 'outcome', 'effects', 'duration_ms',
            'error_code', 'reason', 'transport', 'operation_id', 'correlation_id', 'traceparent',
        ]));
        $record['event_id'] = $metadata['event_id'] ?? null;

        $this->store($record);
    }

    /** @return array<string, mixed> */
    private function base(string $type): array
    {
        return [
            'type' => $type,
            'id' => (string) Str::uuid(),
            'site' => $this->site(),
            'client_key' => $this->clientKey(),
            'occurred_at' => now()->toIso8601String(),
        ];
    }

    /** @param array<string, mixed> $record */
    private function store(array $record): bool
    {
        try {
            $this->sink->write($record);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    private function site(): string
    {
        $configured = config('mcp_insights.site');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }
        $appUrl = config('app.url');
        $host = is_string($appUrl) ? parse_url($appUrl, PHP_URL_HOST) : null;

        return is_string($host) ? $host : 'unknown';
    }

    private function clientKey(): ?string
    {
        $token = app()->bound('request') ? request()->bearerToken() : null;
        $key = config('app.key');
        if ($token === null || $token === '' || ! is_string($key) || $key === '') {
            return null;
        }

        return substr(hash_hmac('sha256', $token, $key), 0, 16);
    }
}
