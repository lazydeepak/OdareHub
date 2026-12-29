<?php

declare(strict_types=1);

namespace Plugins\QCEntries\Services;

/**
 * Responsibility: PDF boundary support for the QC report: row limit and a conservative, module-owned glyph policy for the text rendered with the default DejaVu font.
 * Layer: Plugins\QCEntries\Services
 * Dependencies: None (no vendor font internals).
 * Key Side Effects: None; pure string inspection.
 */
final class QcReportPdfService
{
    public const MAX_ROWS = 200;
    public const MALFORMED_UTF8 = '[malformed UTF-8]';

    /**
     * Deliberately conservative allowlist: only ranges known to be fully
     * covered by DejaVu Sans for this report's Latin content. Anything
     * outside is refused and routed to browser print, never guessed.
     */
    private const ALLOWED_RANGES = [
        [0x0020, 0x007E], // ASCII printable
        [0x00A0, 0x00FF], // Latin-1 Supplement (includes ·)
        [0x0100, 0x017F], // Latin Extended-A
    ];

    /**
     * Individually verified punctuation and symbols (· and — included).
     */
    private const ALLOWED_CODEPOINTS = [
        0x00B7, // middle dot ·
        0x2013, // en dash –
        0x2014, // em dash —
        0x2018, 0x2019, 0x201A, // single quotes
        0x201C, 0x201D, 0x201E, // double quotes
        0x2022, // bullet
        0x2026, // ellipsis
        0x2039, 0x203A, // guillemets
        0x20AC, // euro
    ];

    /** Whether a report row count exceeds the bounded PDF row contract. */
    public static function exceedsRowLimit(int $rowCount): bool
    {
        return $rowCount > self::MAX_ROWS;
    }

    /**
     * Whether one Unicode character is in the PDF font's supported set.
     *
     * Malformed UTF-8 (mb_ord === false) is unsupported so callers can
     * surface it instead of emitting replacement glyphs silently.
     */
    public static function isSupportedCharacter(string $char): bool
    {
        $codepoint = mb_ord($char, 'UTF-8');
        if ($codepoint === false) {
            return false;
        }
        if (in_array($codepoint, self::ALLOWED_CODEPOINTS, true)) {
            return true;
        }
        foreach (self::ALLOWED_RANGES as [$min, $max]) {
            if ($codepoint >= $min && $codepoint <= $max) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int,string> $texts
     * @return array<int,string> unique unsupported characters or MALFORMED_UTF8
     */
    public static function unsupportedCharacters(array $texts): array
    {
        $unsupported = [];
        foreach ($texts as $text) {
            $text = (string)$text;
            if (!mb_check_encoding($text, 'UTF-8')) {
                $unsupported[self::MALFORMED_UTF8] = self::MALFORMED_UTF8;
                continue;
            }
            $length = mb_strlen($text, 'UTF-8');
            for ($i = 0; $i < $length; $i++) {
                $char = mb_substr($text, $i, 1, 'UTF-8');
                if ($char === '' || preg_match('/^[\s\x{00}-\x{1F}]$/u', $char) === 1) {
                    continue;
                }
                if (!self::isSupportedCharacter($char)) {
                    $unsupported[$char] = $char;
                }
            }
        }

        return array_values($unsupported);
    }

    /**
     * Coverage check over the exact HTML that will be handed to PdfService.
     * Markup and style blocks are removed first so only rendered text is
     * verified, including localized labels and entity-encoded characters.
     *
     * @return array<int,string>
     */
    public static function unsupportedHtmlCharacters(string $html): array
    {
        $withoutStyles = (string)preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $html);
        $text = html_entity_decode(strip_tags($withoutStyles), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return self::unsupportedCharacters([$text]);
    }
}
