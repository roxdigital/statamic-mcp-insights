<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Tests\Support;

use RoxDigital\McpInsights\Sinks\Sink;

final class ArraySink implements Sink
{
    /** @var list<array<string, mixed>> */
    public array $records = [];

    public bool $fail = false;

    public function write(array $record): void
    {
        if ($this->fail) {
            throw new \RuntimeException('sink down');
        }
        $this->records[] = $record;
    }

    /** @return list<array<string, mixed>> */
    public function ofType(string $type): array
    {
        return array_values(array_filter($this->records, fn (array $r): bool => $r['type'] === $type));
    }
}
