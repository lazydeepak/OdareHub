<?php
declare(strict_types=1);

/**
 * Region-aware guard evidence for check_studio_boundary.sh.
 *
 * Usage: php studio_boundary_guard.php filter <matches-file>
 *
 * Reads `path:line:content` matches from the file and prints only those it
 * cannot prove to be inside the approved guarded region or authorized route.
 * File-wide guard presence is deliberately not sufficient: a reference moved
 * outside its guard is printed again.
 */

$mode = (string)($argv[1] ?? '');
$matchesFile = (string)($argv[2] ?? '');

if ($mode !== 'filter' || !is_file($matchesFile)) {
    fwrite(STDERR, "usage: studio_boundary_guard.php filter <matches-file>\n");
    exit(2);
}

$kept = [];
foreach (file($matchesFile) ?: [] as $match) {
    $match = rtrim($match, "\n");
    if ($match === '') {
        continue;
    }
    [$path, $lineNo, $content] = parseMatch($match);
    if (!is_file($path) || !isApproved($path, (int)$lineNo, $content)) {
        $kept[] = $match;
    }
}

if ($kept !== []) {
    echo implode("\n", $kept) . "\n";
}

/**
 * @return array{0:string,1:string,2:string}
 */
function parseMatch(string $match): array
{
    // The search tool prefixes its own match line number when filtering a file.
    $match = (string)preg_replace('/^\d+:/', '', $match, 1);
    $parts = explode(':', $match, 3);
    return [$parts[0] ?? '', $parts[1] ?? '0', $parts[2] ?? ''];
}

function isApproved(string $path, int $line, string $content): bool
{
    // Approved Studio entry link: a redirect emitted by the conditional
    // Platform entry helper, which returns an explicit unavailable response
    // when Studio is disabled.
    if (str_contains($content, '$platformStudioEntry(')
        && str_contains($content, '/apps/studio/')) {
        return true;
    }

    if ($path === 'apps/Platform/Routes/10_generated_modules_runtime.php') {
        if (str_contains($content, '$platformStudioRuntimeEnabled && class_exists(GuiStudioService::class)')) {
            return true;
        }
        return str_contains($content, 'StudioAuthorizationService::resolveRole')
            && lineInGuardedBlock($path, $line, '$platformStudioRuntimeEnabled && class_exists(GuiStudioService::class)');
    }

    if ($path === 'apps/Platform/Routes/20_studio_bridge.php') {
        $source = (string)file_get_contents($path);
        $redirectLines = [];
        foreach (file($path) ?: [] as $index => $candidate) {
            if (str_contains($candidate, 'Location: /apps/studio')) {
                $redirectLines[] = $index + 1;
            }
        }
        return str_contains($content, 'Location: /apps/studio')
            && count($redirectLines) === 1
            && $redirectLines[0] === $line
            && str_contains($source, "app_key=? LIMIT 1', ['studio']")
            && lineAfterGuardedIf($path, $line, '!$studioAliasEnabled || !is_file($studioRoutesFile)');
    }

    if ($path === 'apps/Platform/Routes/90_dashboard_shell.php') {
        // Only the guarded ternary/call expression; an unguarded reference fails.
        return str_contains($content, 'class_exists(')
            || lineInGuardedStatement($path, $line, 'class_exists(GuiStudioService::class)');
    }

    if ($path === 'apps/Platform/Routes/40_platform_ops_b.php') {
        return lineInRouteSegmentWith($path, $line, ['OPS_ENABLE_LEGACY_DESIGN_STUDIO', 'authority_role']);
    }

    if ($path === 'apps/Platform/Routes/50_platform_ops_c.php') {
        return lineInRouteSegmentWith($path, $line, ['OPS_ENABLE_LEGACY_DESIGN_STUDIO', 'authority_role']);
    }

    return false;
}

function lineInGuardedBlock(string $path, int $targetLine, string $guardNeedle): bool
{
    $lines = file($path) ?: [];
    $guardLine = null;
    foreach ($lines as $index => $line) {
        if (str_contains($line, $guardNeedle)) {
            $guardLine = $index + 1;
            break;
        }
    }
    if ($guardLine === null) {
        return false;
    }
    $closeLine = guardedBlockCloseLine(implode('', $lines), $guardLine);

    return $closeLine !== null && $targetLine >= $guardLine && $targetLine <= $closeLine;
}

function lineAfterGuardedIf(string $path, int $targetLine, string $guardNeedle): bool
{
    $lines = file($path) ?: [];
    $guardLine = null;
    foreach ($lines as $index => $line) {
        if (str_contains($line, $guardNeedle)) {
            $guardLine = $index + 1;
            break;
        }
    }
    if ($guardLine === null) {
        return false;
    }
    $closeLine = guardedBlockCloseLine(implode('', $lines), $guardLine);

    return $closeLine !== null && $targetLine > $closeLine;
}

/**
 * A continuation line belongs to a guarded expression while no statement
 * boundary separates it from the class_exists() guard.
 */
function lineInGuardedStatement(string $path, int $targetLine, string $guardNeedle): bool
{
    $lines = file($path) ?: [];
    for ($i = $targetLine - 2; $i >= 0; $i--) {
        if (str_contains($lines[$i], $guardNeedle)) {
            return true;
        }
        if (str_contains($lines[$i], ';')) {
            return false;
        }
    }

    return false;
}

/**
 * @param array<int,string> $requiredNeedles
 */
function lineInRouteSegmentWith(string $path, int $targetLine, array $requiredNeedles): bool
{
    $lines = file($path) ?: [];
    if (!isset($lines[$targetLine - 1])) {
        return false;
    }
    $start = 0;
    for ($i = $targetLine - 1; $i >= 0; $i--) {
        if (preg_match('/\$router->(get|post)\(/', $lines[$i]) === 1) {
            $start = $i;
            break;
        }
    }
    $end = count($lines) - 1;
    for ($i = $start + 1; $i < count($lines); $i++) {
        if (preg_match('/^\}\);/', $lines[$i]) === 1) {
            $end = $i;
            break;
        }
    }
    if ($targetLine - 1 > $end) {
        return false;
    }
    $segment = implode('', array_slice($lines, $start, $end - $start + 1));
    foreach ($requiredNeedles as $needle) {
        if ($needle === '' || !str_contains($segment, $needle)) {
            return false;
        }
    }

    return true;
}

function guardedBlockCloseLine(string $source, int $guardLine): ?int
{
    $tokens = token_get_all($source);
    $depth = 0;
    $started = false;
    $line = 1;
    foreach ($tokens as $token) {
        $text = is_array($token) ? $token[1] : $token;
        $tokenLine = is_array($token) ? (int)$token[2] : $line;
        $line += substr_count($text, "\n");
        if (!$started) {
            if ($tokenLine >= $guardLine && $text === '{') {
                $started = true;
                $depth = 1;
            }
            continue;
        }
        if ($text === '{') {
            $depth++;
            continue;
        }
        if ($text === '}') {
            $depth--;
            if ($depth === 0) {
                return $tokenLine;
            }
        }
    }

    return null;
}
