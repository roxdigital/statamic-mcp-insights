<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Sinks;

/**
 * One JSON line per record to a stream: `php://stderr` (default, ends up in the
 * container or FPM log) or `php://stdout`. Under php-fpm stdout is the HTTP
 * response, so use it only for CLI or when your platform captures it.
 */
final class StreamSink implements Sink
{
    public function __construct(private readonly string $target = 'php://stderr') {}

    public static function make(): self
    {
        $target = config('mcp_insights.stream.target');

        return new self(is_string($target) && $target !== '' ? $target : 'php://stderr');
    }

    public function write(array $record): void
    {
        $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";

        $handle = @fopen($this->target, 'ab');
        if ($handle === false) {
            throw new \RuntimeException("Cannot open {$this->target}");
        }
        fwrite($handle, $line);
        fclose($handle);
    }
}
