<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Tests;

use PHPUnit\Framework\TestCase;
use RoxDigital\McpInsights\Redactor;

class RedactorTest extends TestCase
{
    public function test_it_blanks_emails_tokens_card_numbers_and_key_shapes(): void
    {
        $out = (new Redactor)->clean('mail jan@example.nl, header Bearer abc.def-123, card 4111 1111 1111 1111, key sk-abcdefghijklmnop1234');

        $this->assertTrue($out['redacted']);
        foreach (['jan@example.nl', 'abc.def-123', '4111', 'sk-abcdefghijklmnop1234'] as $secret) {
            $this->assertStringNotContainsString($secret, $out['text']);
        }
    }

    public function test_it_leaves_ordinary_requests_alone(): void
    {
        $text = 'Maak een nieuwe pagina "Over ons" in de collectie pages';

        $this->assertSame(['text' => $text, 'truncated' => false, 'redacted' => false], (new Redactor)->clean($text));
    }

    public function test_it_truncates_by_characters(): void
    {
        $out = (new Redactor(maxLength: 5))->clean('ééééééééé');

        $this->assertSame('ééééé', $out['text']);
        $this->assertTrue($out['truncated']);
    }

    public function test_it_can_be_switched_off_and_takes_extra_patterns(): void
    {
        $this->assertSame('a@b.nl', (new Redactor(redact: false))->clean('a@b.nl')['text']);
        $this->assertSame('see [redacted]', (new Redactor(extraPatterns: ['/PROJECT-\d+/']))->clean('see PROJECT-42')['text']);
    }
}
