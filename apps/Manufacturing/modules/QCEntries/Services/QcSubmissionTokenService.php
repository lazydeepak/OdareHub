<?php

declare(strict_types=1);

namespace Plugins\QCEntries\Services;

/**
 * Responsibility: Issue and consume single-use, purpose-scoped QC submission tokens in the session, separate from CSRF, with TTL and bounded retention.
 * Layer: Plugins\QCEntries\Services
 * Dependencies: None (uses the PHP session superglobal only).
 * Key Side Effects: Reads and writes $_SESSION['qc_submission_tokens']; no database access.
 */
final class QcSubmissionTokenService
{
    public const SESSION_KEY = 'qc_submission_tokens';
    public const TTL_SECONDS = 7200;
    public const MAX_TOKENS = 50;
    public const PURPOSE_INSPECTION = 'inspection';
    public const PURPOSE_WORK_ENTRY_DEFECT = 'work_entry_defect';
    public const PURPOSE_COVERAGE_DRAFT = 'coverage_draft';
    public const PURPOSE_WORK_ENTRY_MATERIAL = 'work_entry_material';
    public const PURPOSE_WORK_ENTRY_RECEIPT = 'work_entry_receipt';
    public const PURPOSE_WORK_ENTRY_PRODUCTION = 'work_entry_production';
    public const PURPOSE_WORK_ENTRY_WASTE = 'work_entry_waste';

    /**
     * Issue one token for one rendered form. Multiple open forms keep
     * independent tokens; expired entries are pruned and retention is
     * bounded to the newest MAX_TOKENS entries. `$now` stays the first
     * parameter for existing database-free probes.
     */
    public static function issue(?int $now = null, string $purpose = self::PURPOSE_INSPECTION): string
    {
        $now ??= time();
        $purpose = self::requirePurpose($purpose);
        $tokens = self::prune($now);
        $token = bin2hex(random_bytes(16));
        $tokens[$token] = ['issued_at' => $now, 'purpose' => $purpose];
        if (count($tokens) > self::MAX_TOKENS) {
            uasort($tokens, static fn (array $a, array $b): int => $a['issued_at'] <=> $b['issued_at']);
            $tokens = array_slice($tokens, -self::MAX_TOKENS, null, true);
        }
        $_SESSION[self::SESSION_KEY] = $tokens;

        return $token;
    }

    /**
     * Consume a token exactly once and only for its issuing purpose.
     * Missing, malformed, expired, replayed or wrong-purpose tokens
     * return false and are never removed by the wrong-purpose attempt.
     */
    public static function consume(string $token, ?int $now = null, string $purpose = self::PURPOSE_INSPECTION): bool
    {
        $now ??= time();
        if (!in_array($purpose, [self::PURPOSE_INSPECTION, self::PURPOSE_WORK_ENTRY_DEFECT, self::PURPOSE_COVERAGE_DRAFT, self::PURPOSE_WORK_ENTRY_MATERIAL, self::PURPOSE_WORK_ENTRY_RECEIPT, self::PURPOSE_WORK_ENTRY_PRODUCTION, self::PURPOSE_WORK_ENTRY_WASTE], true)) {
            return false;
        }
        $tokens = self::prune($now);
        $valid = self::isWellFormed($token)
            && isset($tokens[$token])
            && $tokens[$token]['purpose'] === $purpose;
        if ($valid) {
            unset($tokens[$token]);
        }
        $_SESSION[self::SESSION_KEY] = $tokens;

        return $valid;
    }

    /**
     * @return array<string,array{issued_at:int,purpose:string}>
     */
    private static function prune(int $now): array
    {
        $raw = $_SESSION[self::SESSION_KEY] ?? [];
        $tokens = [];
        if (is_array($raw)) {
            foreach ($raw as $token => $entry) {
                if (!is_string($token) || !self::isWellFormed($token)) {
                    continue;
                }
                // Legacy entries stored a bare timestamp; they belong to the inspection purpose.
                $issuedAt = is_array($entry) ? ($entry['issued_at'] ?? null) : $entry;
                $purpose = is_array($entry) && in_array(($entry['purpose'] ?? null), [self::PURPOSE_INSPECTION, self::PURPOSE_WORK_ENTRY_DEFECT, self::PURPOSE_COVERAGE_DRAFT, self::PURPOSE_WORK_ENTRY_MATERIAL, self::PURPOSE_WORK_ENTRY_RECEIPT, self::PURPOSE_WORK_ENTRY_PRODUCTION, self::PURPOSE_WORK_ENTRY_WASTE], true)
                    ? (string)$entry['purpose']
                    : self::PURPOSE_INSPECTION;
                if (is_int($issuedAt) && $issuedAt > $now - self::TTL_SECONDS) {
                    $tokens[$token] = ['issued_at' => $issuedAt, 'purpose' => $purpose];
                }
            }
        }
        $_SESSION[self::SESSION_KEY] = $tokens;

        return $tokens;
    }

    /**
     * Restrict token issuance/validation to known submission purposes.
     *
     * Unknown purposes throw so a token minted for one surface cannot be
     * quietly reinterpreted as another surface's single-use token.
     */
    private static function requirePurpose(string $purpose): string
    {
        if (!in_array($purpose, [self::PURPOSE_INSPECTION, self::PURPOSE_WORK_ENTRY_DEFECT, self::PURPOSE_COVERAGE_DRAFT, self::PURPOSE_WORK_ENTRY_MATERIAL, self::PURPOSE_WORK_ENTRY_RECEIPT, self::PURPOSE_WORK_ENTRY_PRODUCTION, self::PURPOSE_WORK_ENTRY_WASTE], true)) {
            throw new \InvalidArgumentException('Unknown QC submission token purpose.');
        }

        return $purpose;
    }

    /** Only 32 lowercase hex characters are well-formed; session normalization drops anything else. */
    private static function isWellFormed(string $token): bool
    {
        return preg_match('/^[a-f0-9]{32}$/', $token) === 1;
    }
}
