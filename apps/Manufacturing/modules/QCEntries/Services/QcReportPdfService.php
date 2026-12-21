<?php

declare(strict_types=1);

namespace Plugins\QCEntries\Services;

/**
 * Responsibility: PDF boundary support for the QC report: row limit and glyph coverage of the exact HTML to be rendered with the configured DejaVu font.
 * Layer: Plugins\QCEntries\Services
 * Dependencies: None (reads Dompdf's bundled DejaVu font metrics).
 * Key Side Effects: Reads the font metrics file; performs no writes and no database access.
 */
final class QcReportPdfService
{
    public const MAX_ROWS = 200;

    public static function exceedsRowLimit(int $rowCount): bool
    {
        return $rowCount > self::MAX_ROWS;
    }

    /**
     * @param array<int,string> $texts
     * @return array<int,string> unique unsupported characters
     */
    public static function unsupportedCharacters(array $texts, ?string $fontMapPath = null): array
    {
        $supported = self::supportedCodepoints($fontMapPath);
        $unsupported = [];
        foreach ($texts as $text) {
            $text = (string)$text;
            $length = mb_strlen($text, 'UTF-8');
            for ($i = 0; $i < $length; $i++) {
                $char = mb_substr($text, $i, 1, 'UTF-8');
                if ($char === '' || preg_match('/^[\s\x{00}-\x{1F}]$/u', $char) === 1) {
                    continue;
                }
                $codepoint = mb_ord($char, 'UTF-8');
                if ($codepoint === false || !isset($supported[$codepoint])) {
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
    public static function unsupportedHtmlCharacters(string $html, ?string $fontMapPath = null): array
    {
        $withoutStyles = (string)preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $html);
        $text = html_entity_decode(strip_tags($withoutStyles), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return self::unsupportedCharacters([$text], $fontMapPath);
    }

    public static function fontMapPath(): string
    {
        return APP_ROOT . '/vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ufm.json';
    }

    /**
     * @return array<int,true>
     */
    private static function supportedCodepoints(?string $fontMapPath): array
    {
        $path = $fontMapPath ?? self::fontMapPath();
        $raw = is_file($path) ? file_get_contents($path) : false;
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $codeToName = is_array($decoded) && is_array($decoded['codeToName'] ?? null) ? $decoded['codeToName'] : null;
        if ($codeToName === null || $codeToName === []) {
            throw new \RuntimeException('PDF font coverage map is unavailable.');
        }

        $supported = [];
        foreach (array_keys($codeToName) as $codepoint) {
            $supported[(int)$codepoint] = true;
        }

        return $supported;
    }
}
