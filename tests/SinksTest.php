<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Tests;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RoxDigital\McpInsights\Sinks\DatabaseSink;
use RoxDigital\McpInsights\Sinks\StreamSink;

class SinksTest extends TestCase
{
    private function record(): array
    {
        return ['type' => 'prompt', 'id' => 'p1', 'site' => 's', 'client_key' => 'k', 'occurred_at' => '2026-01-01T00:00:00+00:00', 'user_request' => 'hallo'];
    }

    public function test_database_sink_stores_the_record(): void
    {
        $migration = require __DIR__ . '/../database/migrations/2026_01_01_000000_create_mcp_insights_table.php';
        $migration->up();

        (new DatabaseSink)->write($this->record());

        $row = DB::table('mcp_insights')->first();
        $this->assertSame('prompt', $row->type);
        $this->assertSame('hallo', json_decode($row->payload, true)['user_request']);
        $this->assertTrue(Schema::hasTable('mcp_insights'));
    }

    public function test_stream_sink_writes_one_json_line(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ins');
        (new StreamSink($file))->write($this->record());

        $this->assertSame('hallo', json_decode(trim((string) file_get_contents($file)), true)['user_request']);
        unlink($file);
    }
}
