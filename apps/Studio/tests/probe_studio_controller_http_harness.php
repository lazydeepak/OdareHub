<?php

declare(strict_types=1);

/**
 * Isolated HTTP/session characterization harness for StudioController
 * (Pass 271). Runs under the disposable-database runner
 * (OH_TEST_ONLY=studio-controller-http) or exits INCONCLUSIVE (2)
 * without disposable authorization, mirroring the sbaio-independence
 * probe guard.
 *
 * A test-only router (generated in a temp docroot, never shipped)
 * presets authenticated sessions server-side behind a random secret
 * header, then dispatches to the REAL StudioController guard/redirect
 * methods and Auth CSRF enforcement over actual HTTP via the PHP
 * built-in server. Credential login itself is out of scope (session
 * state is the characterized boundary). Also characterizes the
 * theme preview model builders in-process.
 * Set STUDIO_HARNESS_DUMP=1 to print theme-model hashes only.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 3)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: studio-controller harness authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';
spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\Base\\Services\\' => '/plugins/Base/Services/',
        'Plugins\\' => '/plugins/',
    ];
    foreach ($map as $prefix => $base) {
        if (str_starts_with($class, $prefix)) {
            $file = APP_ROOT . $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
            return;
        }
    }
});

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Services\AppMigrationService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

$normalizeRoot = static function (mixed $value) use (&$normalizeRoot): mixed {
    if (is_string($value)) {
        return str_replace(APP_ROOT, '<root>', $value);
    }
    if (!is_array($value)) {
        return $value;
    }
    $out = [];
    foreach ($value as $key => $item) {
        $out[$key] = $normalizeRoot($item);
    }
    return $out;
};

$controllerClass = 'Apps\\Studio\\Controllers\\StudioController';
require_once APP_ROOT . '/apps/Studio/Controllers/StudioController.php';
$themeCall = static function (string $method) use ($controllerClass): mixed {
    $m = new ReflectionMethod($controllerClass, $method);
    return $m->invoke(null);
};
$themePreviewModel = $themeCall('buildThemeToolPreviewModel');
$cssLiveOptions = $themeCall('resolveCssLiveEditorThemeOptions');
$themeHashOf = static function (mixed $value) use ($normalizeRoot): string {
    return hash('sha256', (string)json_encode($normalizeRoot($value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
};

if (getenv('STUDIO_HARNESS_DUMP') === '1') {
    echo 'themePreviewModel => ' . $themeHashOf($themePreviewModel) . "\n";
    echo 'cssLiveOptions => ' . $themeHashOf($cssLiveOptions) . "\n";
    exit(0);
}

$expectedThemeHashes = [
    'themePreviewModel' => '9d5f51ba56f817fa3077b37997019dbc9397284f747989d204f1257d5448acd5',
    'cssLiveOptions' => '71d8e7e7d26fb48fa4d4dd12f4788b8b3188be699a9abd89b8b724f3a27c4575',
];
$check($themeHashOf($themePreviewModel) === $expectedThemeHashes['themePreviewModel'], 'locked theme preview model output (Pass 271 baseline)');
$check($themeHashOf($cssLiveOptions) === $expectedThemeHashes['cssLiveOptions'], 'locked css live editor theme options (Pass 271 baseline)');

// --- Seed disposable users -------------------------------------------------
$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$suffix = bin2hex(random_bytes(4));
$seedUser = static function (string $email, string $role, string $authority, string $status) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, display_name, role, authority_role, role_tier, account_status) VALUES (?,?,?,?,?,?,?,?)',
        [$email, 'harness-not-used', 'harness' . $suffix, 'Harness User', $role, $authority, 'editor', $status]
    );
    return (int)DB::conn()->insert_id;
};
$adminId = $seedUser('harness-admin-' . $suffix . '@example.test', 'Platform Operations', 'platform_admin', 'active');
$operatorId = $seedUser('harness-operator-' . $suffix . '@example.test', 'Production Worker', 'app_user', 'active');
$disabledId = $seedUser('harness-disabled-' . $suffix . '@example.test', 'Production Worker', 'app_user', 'disabled');

// Seed assignment rows so context resolution matches real login state.
\Plugins\Base\Services\UserDashboardAssignmentService::saveFromInput([
    'user_id' => $operatorId,
    'authority_role' => 'app_user',
    'operational_role' => 'Production Leader',
    'dashboard_type' => 'production_leader',
    'default_app' => 'manufacturing',
    'assigned_apps' => 'manufacturing',
    'access_profiles' => 'production_operations',
], ['id' => $adminId, 'email' => 'harness-admin-' . $suffix . '@example.test']);
\Plugins\Base\Services\UserDashboardAssignmentService::saveFromInput([
    'user_id' => $adminId,
    'authority_role' => 'platform_admin',
    'operational_role' => 'Platform Operations',
    'default_app' => 'platform',
    'assigned_apps' => 'platform',
], ['id' => $adminId, 'email' => 'harness-admin-' . $suffix . '@example.test']);

// --- Test-only router docroot ---------------------------------------------
$harnessRoot = sys_get_temp_dir() . '/studio-controller-harness-' . bin2hex(random_bytes(4));
$sessionsDir = $harnessRoot . '/sessions';
mkdir($sessionsDir, 0775, true);
$secret = bin2hex(random_bytes(16));
$routerCode = <<<'PHP'
<?php
declare(strict_types=1);
$appRoot = (string)(getenv('STUDIO_HARNESS_APP_ROOT') ?: '');
$secret = (string)(getenv('STUDIO_HARNESS_SECRET') ?: '');
if ($secret === '' || !hash_equals($secret, (string)($_SERVER['HTTP_X_HARNESS_SECRET'] ?? ''))) {
    http_response_code(403);
    echo 'harness secret mismatch';
    return;
}
define('APP_ROOT', $appRoot);
require_once APP_ROOT . '/vendor/autoload.php';
spl_autoload_register(static function (string $class) use ($appRoot): void {
    $map = [
        'Plugins\\Base\\Services\\' => '/plugins/Base/Services/',
        'Plugins\\' => '/plugins/',
    ];
    foreach ($map as $prefix => $base) {
        if (str_starts_with($class, $prefix)) {
            $file = $appRoot . $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
            return;
        }
    }
});
if (is_file(APP_ROOT . '/app/Core/helpers.php')) {
    require_once APP_ROOT . '/app/Core/helpers.php';
}
$sessionDir = (string)(getenv('STUDIO_HARNESS_SESSIONS') ?: '');
if ($sessionDir !== '') {
    session_save_path($sessionDir);
}
\App\Core\Auth::bootSession();
$path = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if ($path === '/__harness/login') {
    $role = (string)($_GET['role'] ?? '');
    $users = json_decode((string)(getenv('STUDIO_HARNESS_USERS') ?: '{}'), true);
    if (!is_array($users) || !isset($users[$role])) {
        http_response_code(400);
        echo 'unknown harness role';
        return;
    }
    $_SESSION['user_id'] = (int)$users[$role];
    echo 'harness-session-set csrf=' . \App\Core\Auth::csrfToken();
    return;
}
if ($path === '/__harness/whoami') {
    if (is_file(APP_ROOT . '/apps/Platform/bootstrap.php')) {
        require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    }
    $authUser = \App\Core\Auth::user();
    $resolved = platform_user_context_contract()->resolveUserContext($authUser);
    echo json_encode([
        'session_user_id' => (int)($_SESSION['user_id'] ?? 0),
        'auth_authority' => (string)($authUser['authority_role'] ?? ''),
        'resolved_authority' => (string)($resolved['authority_role'] ?? ''),
    ]);
    return;
}
if ($path === '/__harness/intended') {
    echo (string)($_SESSION['auth_intended_url'] ?? '');
    return;
}
if ($path === '/csrf-check') {
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    echo 'CSRF_PASSED';
    return;
}
if (in_array($path, ['/guard-admin', '/guard-consumer', '/redirect'], true)) {
    require_once APP_ROOT . '/apps/Studio/Controllers/StudioController.php';
    if (is_file(APP_ROOT . '/apps/Platform/bootstrap.php')) {
        require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    }
    $cls = 'Apps\\Studio\\Controllers\\StudioController';
    if ($path === '/guard-admin') {
        $m = new ReflectionMethod($cls, 'guardPlatformAdmin');
        $m->invoke(null, '/apps/studio');
        echo 'GUARD_PASSED';
        return;
    }
    if ($path === '/guard-consumer') {
        $m = new ReflectionMethod($cls, 'guardReportConsumer');
        $m->invoke(null, '/apps/studio/reports');
        echo 'GUARD_PASSED';
        return;
    }
    $m = new ReflectionMethod($cls, 'redirect');
    $m->invoke(null, '/apps/studio');
    echo 'UNREACHABLE';
    return;
}
http_response_code(404);
echo 'harness-not-found';
PHP;
file_put_contents($harnessRoot . '/router.php', $routerCode);

// --- Start built-in server --------------------------------------------------
$serverEnv = [];
foreach (getenv() as $name => $value) {
    if (is_string($value)) {
        $serverEnv[$name] = $value;
    }
}
$serverEnv['STUDIO_HARNESS_SECRET'] = $secret;
$serverEnv['STUDIO_HARNESS_APP_ROOT'] = APP_ROOT;
$serverEnv['STUDIO_HARNESS_SESSIONS'] = $sessionsDir;
$serverEnv['STUDIO_HARNESS_USERS'] = (string)json_encode([
    'admin' => $adminId,
    'operator' => $operatorId,
    'disabled' => $disabledId,
]);

$port = null;
$process = null;
$logFile = $harnessRoot . '/server.log';
for ($attempt = 0; $attempt < 5 && $process === null; $attempt++) {
    $candidatePort = 18923 + $attempt * 7 + (int)substr(bin2hex(random_bytes(2)), 0, 2) % 5;
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['file', $logFile, 'a'],
        2 => ['file', $logFile, 'a'],
    ];
    $candidate = proc_open(
        ['php', '-S', '127.0.0.1:' . $candidatePort, $harnessRoot . '/router.php'],
        $descriptors,
        $pipes,
        $harnessRoot,
        $serverEnv
    );
    if (!is_resource($candidate)) {
        continue;
    }
    $ready = false;
    for ($i = 0; $i < 30; $i++) {
        $sock = @fsockopen('127.0.0.1', $candidatePort, $errno, $errstr, 0.2);
        if (is_resource($sock)) {
            fclose($sock);
            $ready = true;
            break;
        }
        usleep(100000);
    }
    if ($ready) {
        $process = $candidate;
        $port = $candidatePort;
        break;
    }
    proc_terminate($candidate);
    proc_close($candidate);
}
$check(is_resource($process) && $port !== null, 'harness HTTP server starts on isolated port', (string)$port);
if (!is_resource($process) || $port === null) {
    echo (string)@file_get_contents($logFile) . "\n";
    echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
    exit(1);
}

$request = static function (string $path, string $cookie = '', array $post = []) use ($port, $secret): array {
    $headerLines = ['X-Harness-Secret: ' . $secret];
    if ($cookie !== '') {
        $headerLines[] = 'Cookie: ' . $cookie;
    }
    $context = stream_context_create([
        'http' => [
            'method' => $post !== [] ? 'POST' : 'GET',
            'header' => implode("\r\n", $headerLines),
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 10,
            'content' => $post !== [] ? http_build_query($post) : '',
        ],
    ]);
    $body = @file_get_contents('http://127.0.0.1:' . $port . $path, false, $context);
    $status = 0;
    $headers = [];
    foreach ((array)($http_response_header ?? []) as $line) {
        if (preg_match('#^HTTP/\S+ (\d+)#', $line, $m)) {
            $status = (int)$m[1];
            continue;
        }
        if (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($name))][] = trim($value);
        }
    }
    return [$status, $headers, is_string($body) ? $body : ''];
};

$cookiePairFrom = static function (array $headers): string {
    foreach ((array)($headers['set-cookie'] ?? []) as $cookieLine) {
        $pair = trim(explode(';', $cookieLine)[0]);
        if ($pair !== '') {
            return $pair;
        }
    }
    return '';
};

[$anonStatus, $anonHeaders] = $request('/guard-admin');
$check($anonStatus === 302 && (($anonHeaders['location'][0] ?? '') === '/login'), 'anonymous guard-admin redirects to login (Pass 271 baseline)', $anonStatus . ' ' . ($anonHeaders['location'][0] ?? ''));

[$opLoginStatus, $opLoginHeaders, $opLoginBody] = $request('/__harness/login?role=operator');
$opCookie = $cookiePairFrom($opLoginHeaders);
$check($opLoginStatus === 200 && $opCookie !== '' && str_contains($opLoginBody, 'harness-session-set'), 'operator harness session establishes cookie (Pass 271 baseline)');
[$opWhoStatus, , $opWhoBody] = $request('/__harness/whoami', $opCookie);
$opWho = json_decode($opWhoBody, true);
$check($opWhoStatus === 200 && ($opWho['session_user_id'] ?? null) === $operatorId && ($opWho['resolved_authority'] ?? '') === 'app_user', 'operator session resolves app_user authority (Pass 271 baseline)', $opWhoBody);

[$opAdminStatus, $opAdminHeaders] = $request('/guard-admin', $opCookie);
$check($opAdminStatus === 302 && (($opAdminHeaders['location'][0] ?? '') === '/ops/dashboard'), 'app_user guard-admin redirects to ops dashboard (Pass 271 baseline)', $opAdminStatus . ' ' . ($opAdminHeaders['location'][0] ?? ''));

[$opConsumerStatus, , $opConsumerBody] = $request('/guard-consumer', $opCookie);
$check($opConsumerStatus === 200 && str_contains($opConsumerBody, 'GUARD_PASSED'), 'app_user guard-consumer passes (Pass 271 baseline)');

[$adLoginStatus, $adLoginHeaders, $adLoginBody] = $request('/__harness/login?role=admin');
$adCookie = $cookiePairFrom($adLoginHeaders);
[$adWhoStatus, , $adWhoBody] = $request('/__harness/whoami', $adCookie);
$adWho = json_decode($adWhoBody, true);
$check($adWhoStatus === 200 && ($adWho['session_user_id'] ?? null) === $adminId && ($adWho['resolved_authority'] ?? '') === 'platform_admin', 'admin session resolves platform_admin authority (Pass 271 baseline)', $adWhoBody);
[$adAdminStatus, , $adAdminBody] = $request('/guard-admin', $adCookie);
$check($adLoginStatus === 200 && $adAdminStatus === 200 && str_contains($adAdminBody, 'GUARD_PASSED'), 'platform_admin guard-admin passes (Pass 271 baseline)');
preg_match('/csrf=([a-f0-9]+)/', $adLoginBody, $csrfMatch);
$adminCsrf = (string)($csrfMatch[1] ?? '');

[$disLoginStatus, $disLoginHeaders] = $request('/__harness/login?role=disabled');
$disCookie = $cookiePairFrom($disLoginHeaders);
[$disStatus, $disHeaders] = $request('/guard-consumer', $disCookie);
$check($disLoginStatus === 200 && $disStatus === 302 && (($disHeaders['location'][0] ?? '') === '/login'), 'disabled account session is denied as anonymous (Pass 271 baseline)', $disStatus . ' ' . ($disHeaders['location'][0] ?? ''));

[$csrfOkStatus, , $csrfOkBody] = $request('/csrf-check', $adCookie, ['csrf' => $adminCsrf]);
$check($csrfOkStatus === 200 && str_contains($csrfOkBody, 'CSRF_PASSED'), 'valid CSRF token passes enforcement (Pass 271 baseline)');

[$csrfBadStatus, , $csrfBadBody] = $request('/csrf-check', $adCookie, ['csrf' => 'deadbeefdeadbeefdeadbeefdeadbeef']);
$check($csrfBadStatus === 419 && str_contains($csrfBadBody, 'Invalid or expired form token.'), 'invalid CSRF token denied with 419 error page (Pass 271 baseline)', (string)$csrfBadStatus);

[$redirStatus, $redirHeaders] = $request('/redirect', $adCookie);
$check($redirStatus === 302 && (($redirHeaders['location'][0] ?? '') === '/apps/studio'), 'redirect helper emits target location (Pass 271 baseline)');

[$intStatus, , $intBody] = $request('/__harness/intended', $cookiePairFrom($anonHeaders) !== '' ? $cookiePairFrom($anonHeaders) : $opCookie);
$check($intStatus === 200 && trim($intBody) === '/apps/studio', 'anonymous denial records intended url in session (Pass 271 baseline)', trim($intBody));

if (class_exists('Apps\\Studio\\Services\\StudioThemePreviewModelService')) {
    $directPreview = \Apps\Studio\Services\StudioThemePreviewModelService::buildThemeToolPreviewModel();
    $check($normalizeRoot($directPreview) === $normalizeRoot($themePreviewModel), 'extracted service matches controller: buildThemeToolPreviewModel');
    $directOptions = \Apps\Studio\Services\StudioThemePreviewModelService::resolveCssLiveEditorThemeOptions();
    $check($normalizeRoot($directOptions) === $normalizeRoot($cssLiveOptions), 'extracted service matches controller: resolveCssLiveEditorThemeOptions');
}

proc_terminate($process);
proc_close($process);

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
