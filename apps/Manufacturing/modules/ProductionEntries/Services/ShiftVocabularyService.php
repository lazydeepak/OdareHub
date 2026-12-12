<?php
declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

/**
 * Owner-approved normalization of the free-text production entry shift.
 *
 * Historical values are preserved: normalization is read-only and never
 * migrates or rewrites stored rows. Unknown values stay unrecognized rather
 * than being guessed into a shift.
 */
final class ShiftVocabularyService
{
    public const CANONICAL = ['day', 'swing', 'night', 'general'];

    private const ALIASES = [
        'day' => 'day',
        'd' => 'day',
        '1' => 'day',
        '1st' => 'day',
        '1st shift' => 'day',
        'first' => 'day',
        'first shift' => 'day',
        'day shift' => 'day',
        'morning' => 'day',
        'a' => 'day',
        'swing' => 'swing',
        '2' => 'swing',
        '2nd' => 'swing',
        '2nd shift' => 'swing',
        'second' => 'swing',
        'second shift' => 'swing',
        'swing shift' => 'swing',
        'evening' => 'swing',
        'b' => 'swing',
        'night' => 'night',
        '3' => 'night',
        '3rd' => 'night',
        '3rd shift' => 'night',
        'third' => 'night',
        'third shift' => 'night',
        'night shift' => 'night',
        'graveyard' => 'night',
        'graveyard shift' => 'night',
        'c' => 'night',
        'general' => 'general',
        'gen' => 'general',
        'default' => 'general',
    ];

    public static function normalize(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $key = strtolower(trim($value));
        $key = preg_replace('/\s+/', ' ', $key) ?? $key;
        $key = rtrim($key, '.');
        if ($key === '') {
            return null;
        }
        if (in_array($key, self::CANONICAL, true)) {
            return $key;
        }

        return self::ALIASES[$key] ?? null;
    }

    public static function isCanonical(mixed $value): bool
    {
        return is_string($value) && in_array(strtolower(trim($value)), self::CANONICAL, true);
    }

    /** @return array<string,string> */
    public static function aliases(): array
    {
        return self::ALIASES;
    }

    /**
     * @return array{raw:?string,canonical:?string,state:string,historical_value_preserved:bool}
     */
    public static function summarize(mixed $value): array
    {
        $canonical = self::normalize($value);

        return [
            'raw' => is_string($value) ? trim($value) : null,
            'canonical' => $canonical,
            'state' => $canonical === null ? 'unrecognized' : 'normalized',
            'historical_value_preserved' => true,
        ];
    }
}
