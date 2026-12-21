<?php

declare(strict_types=1);

namespace Plugins\QCEntries\Services;

/**
 * Responsibility: Issue and consume single-use QC submission tokens in the session, separate from CSRF, with TTL and bounded retention.
 * Layer: Plugins\QCEntries\Services
 * Dependencies: None (uses the PHP session superglobal only).
 * Key Side Effects: Reads and writes $_SESSION['qc_submission_tokens']; no database access.
 */
final class QcSubmissionTokenService
{
    public const SESSION_KEY = 'qc_submission_tokens';
    public const TTL_SECONDS = 7200;
    public const MAX_TOKENS = 50;

    /**
     * Issue one token for one rendered form. Multiple open forms keep
     * independent tokens; expired entries are pruned and retention is
     * bounded to the newest MAX_TOKENS entries.
     */
    public static function issue(?int $now = null): string
    {
        $now ??= time();
        $tokens = self::prune($now);
        $token = bin2hex(random_bytes(16));
        $tokens[$token] = $now;
        if (count($tokens) > self::MAX_TOKENS) {
            asort($tokens);
            $tokens = array_slice($tokens, -self::MAX_TOKENS, null, true);
        }
        $_SESSION[self::SESSION_KEY] = $tokens;

        return $token;
    }

    /**
     * Consume a token exactly once. Missing, malformed, expired or
     * already-consumed tokens return false and never fall back.
     */
    public static function consume(string $token, ?int $now = null): bool
    {
        $now ??= time();
        $tokens = self::prune($now);
        $valid = self::isWellFormed($token) && isset($tokens[$token]);
        if ($valid) {
            unset($tokens[$token]);
        }
        $_SESSION[self::SESSION_KEY] = $tokens;

        return $valid;
    }

    /**
     * @return array<string,int>
     */
    private static function prune(int $now): array
    {
        $raw = $_SESSION[self::SESSION_KEY] ?? [];
        $tokens = [];
        if (is_array($raw)) {
            foreach ($raw as $token => $issuedAt) {
                if (is_string($token)
                    && self::isWellFormed($token)
                    && is_int($issuedAt)
                    && $issuedAt > $now - self::TTL_SECONDS) {
                    $tokens[$token] = $issuedAt;
                }
            }
        }
        $_SESSION[self::SESSION_KEY] = $tokens;

        return $tokens;
    }

    private static function isWellFormed(string $token): bool
    {
        return preg_match('/^[a-f0-9]{32}$/', $token) === 1;
    }
}
