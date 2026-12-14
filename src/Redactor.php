<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights;

/** Blanks out what must not be stored from free text, then caps its length. */
final class Redactor
{
    private const BUILT_IN = [
        // Email addresses
        '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/',
        // Authorization headers pasted into a prompt
        '/\b(?:Bearer|Basic)\s+[A-Za-z0-9\-._~+\/]+=*/i',
        // Card-like digit runs (13-19 digits, optionally separated)
        '/\b(?:\d[ \-]*?){13,19}\b/',
        // Common API key shapes
        '/\b(?:sk|pk|ghp|gho|xox[abp])[-_][A-Za-z0-9_\-]{16,}\b/',
    ];

    /** @param list<string> $extraPatterns */
    public function __construct(
        private readonly int $maxLength = 4000,
        private readonly bool $redact = true,
        private readonly array $extraPatterns = [],
    ) {}

    public static function fromConfig(): self
    {
        $max = config('mcp_insights.prompt.max_length', 4000);
        $extra = config('mcp_insights.prompt.redact_patterns', []);

        return new self(
            is_int($max) && $max > 0 ? $max : 4000,
            (bool) config('mcp_insights.prompt.redact', true),
            is_array($extra) ? array_values(array_filter($extra, 'is_string')) : [],
        );
    }

    /** @return array{text: string, truncated: bool, redacted: bool} */
    public function clean(string $text): array
    {
        $redacted = false;
        if ($this->redact) {
            foreach ([...self::BUILT_IN, ...$this->extraPatterns] as $pattern) {
                $result = @preg_replace($pattern, '[redacted]', $text);
                if (is_string($result) && $result !== $text) {
                    $redacted = true;
                    $text = $result;
                }
            }
        }

        $truncated = mb_strlen($text) > $this->maxLength;
        if ($truncated) {
            $text = mb_substr($text, 0, $this->maxLength);
        }

        return ['text' => $text, 'truncated' => $truncated, 'redacted' => $redacted];
    }
}
