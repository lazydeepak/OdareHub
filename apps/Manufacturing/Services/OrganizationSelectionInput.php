<?php
declare(strict_types=1);

namespace Apps\Manufacturing\Services;

/**
 * Strict organization-selection input parsing (OH-MFG-ORG-INPUT-01).
 *
 * Establishes input validity only. It never resolves membership, grants
 * access, constructs an authenticated context, or changes ownership;
 * ProductOrganizationScope remains the admission authority for a selected id.
 */
final class OrganizationSelectionInput
{
    public const ABSENT = 'absent';
    public const SELECTED = 'selected';
    public const INVALID = 'invalid';

    /**
     * @return array{state:string,id:int}
     */
    public static function parse(mixed $raw): array
    {
        if ($raw === null) {
            return self::result(self::ABSENT);
        }

        if (is_int($raw)) {
            if ($raw === 0) {
                return self::result(self::ABSENT);
            }
            return $raw > 0 ? self::result(self::SELECTED, $raw) : self::result(self::INVALID);
        }

        if (is_string($raw)) {
            if ($raw === '' || $raw === '0') {
                return self::result(self::ABSENT);
            }
            if (preg_match('/^[1-9][0-9]*$/', $raw) !== 1) {
                return self::result(self::INVALID);
            }
            $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            return $id === false
                ? self::result(self::INVALID)
                : self::result(self::SELECTED, (int)$id);
        }

        // Arrays, booleans, floats, and any other shape are invalid.
        return self::result(self::INVALID);
    }

    /**
     * The no-organization legacy branch is reachable only for a genuinely
     * absent selection, never for invalid input.
     *
     * @param array{state?:string,id?:int} $parsed
     */
    public static function allowsLegacyBranch(array $parsed): bool
    {
        return (string)($parsed['state'] ?? '') === self::ABSENT;
    }

    /**
     * @param array{state?:string,id?:int} $parsed
     */
    public static function selectedId(array $parsed): ?int
    {
        return (string)($parsed['state'] ?? '') === self::SELECTED
            ? (int)($parsed['id'] ?? 0)
            : null;
    }

    /**
     * @param array{state?:string,id?:int} $parsed
     */
    public static function isInvalid(array $parsed): bool
    {
        return (string)($parsed['state'] ?? '') === self::INVALID;
    }

    /**
     * @return array{state:string,id:int}
     */
    private static function result(string $state, int $id = 0): array
    {
        return ['state' => $state, 'id' => $id];
    }
}
