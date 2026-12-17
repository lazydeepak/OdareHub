<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [
        'GET' => [],
        'POST' => [],
    ];

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$this->norm($path)] = $handler;
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes['POST'][$this->norm($path)] = $handler;
    }

    private function norm(string $p): string
    {
        $p = '/' . ltrim($p, '/');
        $p = preg_replace('#/+#', '/', $p);
        return rtrim($p, '/') ?: '/';
    }

    public function dispatch(string $method, string $path)
    {
        $method = strtoupper($method);
        $path = $this->norm($path);

        if (function_exists('base_enforce_assignment_access')) {
            base_enforce_assignment_access($path, $method);
        }

        $handler = $this->routes[$method][$path] ?? null;

        if (!$handler) {
            http_response_code(404);
            $safePath = htmlspecialchars($path, ENT_QUOTES, 'UTF-8');
            $notFoundLabel = function_exists('t') ? (string)t('common.not_found') : 'Not found.';
            $homeUrl = '/login';
            try {
                if (class_exists(Auth::class) && Auth::isLoggedIn()) {
                    $homeUrl = '/';
                }
            } catch (\Throwable) {
                $homeUrl = '/login';
            }
            echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
                . '<meta name="viewport" content="width=device-width, initial-scale=1">'
                . '<title>404 · ' . $safePath . '</title>'
                . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--bg,#0b1220);color:var(--text,#e8eefc);font-family:system-ui,-apple-system,"Segoe UI",sans-serif}'
                . '.nf{max-width:520px;padding:24px;text-align:center}'
                . '.nf h1{font-size:20px;margin:0 0 8px}'
                . '.nf p{margin:0 0 18px;color:var(--muted,#9fb1d8);word-break:break-all}'
                . '.nf a{display:inline-block;padding:9px 16px;border:1px solid var(--line,#1d2e55);border-radius:999px;color:var(--text,#e8eefc);text-decoration:none}'
                . '.nf a:hover{border-color:var(--accent,#77a7ff)}</style></head><body>'
                . '<main class="nf"><h1>404 · ' . htmlspecialchars($notFoundLabel, ENT_QUOTES, 'UTF-8') . '</h1>'
                . '<p>' . $safePath . '</p>'
                . '<a href="' . $homeUrl . '">OdareHub</a></main></body></html>';
            return null;
        }

        return $handler();
    }

    public function listRoutes(): array
    {
        return $this->routes;
    }

    /**
     * Begin a synchronous route-registration scope.
     *
     * The snapshot is intentionally owned by the caller so a failed plugin
     * operation can restore only the router state that existed before it.
     * This is not a second route registry or a dispatch-path change.
     *
     * @return array<string,array<string,callable>>
     */
    public function beginRouteRegistrationScope(): array
    {
        return $this->routes;
    }

    /**
     * Commit a route-registration scope. Registration is already live, so the
     * successful path requires no additional mutation.
     *
     * @param array<string,array<string,callable>> $snapshot
     */
    public function commitRouteRegistrationScope(array $snapshot): void
    {
        // The snapshot is retained only for the failure path.
    }

    /**
     * Restore the route map captured before a failed registration operation.
     *
     * @param array<string,array<string,callable>> $snapshot
     */
    public function rollbackRouteRegistrationScope(array $snapshot): void
    {
        $this->routes = $snapshot;
    }
}
