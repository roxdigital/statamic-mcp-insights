<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Sinks;

/** One JSON object per line, one file per day. */
final class FileSink implements Sink
{
    public function __construct(private readonly string $directory) {}

    public static function make(): self
    {
        $configured = config('mcp_insights.file.path');

        return new self(is_string($configured) && $configured !== '' ? $configured : storage_path('statamic-mcp-insights'));
    }

    public function write(array $record): void
    {
        $this->assertNotPublic();

        if (! is_dir($this->directory) && ! @mkdir($this->directory, 0750, true) && ! is_dir($this->directory)) {
            throw new \RuntimeException("Cannot create {$this->directory}");
        }

        $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";

        $file = $this->directory . '/insights-' . gmdate('Y-m-d') . '.jsonl';
        $isNew = ! file_exists($file);

        if (file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) {
            throw new \RuntimeException('Cannot write the insights file.');
        }

        if ($isNew) {
            @chmod($file, 0640); // owner and group only
        }
    }

    /** Records hold user text: never write them where the web server can serve them. */
    private function assertNotPublic(): void
    {
        $dir = realpath($this->directory) ?: $this->directory;
        $public = realpath(public_path()) ?: public_path();

        if ($dir === $public || str_starts_with($dir . '/', rtrim($public, '/') . '/')) {
            throw new \RuntimeException('The insights path must not be inside the public directory.');
        }
    }
}
