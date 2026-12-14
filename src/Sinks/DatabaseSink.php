<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Sinks;

use Illuminate\Support\Facades\DB;

/** One row per record in `mcp_insights`; the full record is kept in `payload`. */
final class DatabaseSink implements Sink
{
    public function __construct(
        private readonly ?string $connection = null,
        private readonly string $table = 'mcp_insights',
    ) {}

    public static function make(): self
    {
        $connection = config('mcp_insights.database.connection');
        $table = config('mcp_insights.database.table', 'mcp_insights');

        return new self(is_string($connection) && $connection !== '' ? $connection : null, is_string($table) ? $table : 'mcp_insights');
    }

    public function write(array $record): void
    {
        DB::connection($this->connection)->table($this->table)->insert([
            'id' => (string) ($record['id'] ?? $record['event_id'] ?? \Illuminate\Support\Str::uuid()),
            'type' => (string) $record['type'],
            'site' => $record['site'] ?? null,
            'client_key' => $record['client_key'] ?? null,
            'occurred_at' => $record['occurred_at'],
            'payload' => json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        ]);
    }
}
