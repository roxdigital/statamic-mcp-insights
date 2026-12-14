<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Tests;

use RoxDigital\McpInsights\Sinks\FileSink;
use RoxDigital\McpInsights\Sinks\HttpSink;

class PrivacyTest extends TestCase
{
    public function test_it_refuses_to_write_inside_the_public_directory(): void
    {
        $sink = new FileSink(public_path('insights'));

        $this->expectException(\RuntimeException::class);
        $sink->write(['type' => 'prompt']);
    }

    public function test_files_are_private_to_owner_and_group(): void
    {
        $dir = sys_get_temp_dir() . '/insights-' . uniqid();
        (new FileSink($dir))->write(['type' => 'prompt']);

        $file = glob($dir . '/*.jsonl')[0];
        $this->assertSame('0640', substr(sprintf('%o', fileperms($file)), -4));
        $this->assertSame('0750', substr(sprintf('%o', fileperms($dir)), -4));

        array_map('unlink', glob($dir . '/*'));
        rmdir($dir);
    }

    public function test_the_collector_must_use_https(): void
    {
        config(['mcp_insights.http.url' => 'http://collector.test/in', 'mcp_insights.http.secret' => 's']);

        $this->expectException(\LogicException::class);
        HttpSink::make();
    }
}
