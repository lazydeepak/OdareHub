<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

use Apps\Studio\Tools\CustomizationStudio\Diagnose\ThemeDoctor\Services\ThemeDoctorAnalyzer;
use Apps\Studio\Tools\CustomizationStudio\Diagnose\ThemeDoctor\Services\ThemeRegistryReaderService;

/**
 * Responsibility: Studio theme preview model construction
 * (extracted Pass 271 from StudioController; behavior verbatim).
 * Read-only: resolves available theme styles and source files,
 * reads theme token selectors and assembles the theme-tool
 * preview model (registry summary, doctor findings, health
 * score). No writes; HTTP handling, authorization guards and
 * response rendering stay in StudioController, which keeps
 * delegating facades. CSS-token-editor save behavior is untouched.
 */
final class StudioThemePreviewModelService
{
    public static function buildThemeToolPreviewModel(): array
    {
        $themeCssPath = APP_ROOT . '/public/assets/theme.css';
        $selectors = self::readThemeTokenSelectors($themeCssPath);
        $registry = ThemeRegistryReaderService::readSummary($selectors);
        $availableStyles = self::resolveAvailableThemeStyles();
        $sourceFiles = self::resolveThemeSourceFiles();
        $analysis = ThemeDoctorAnalyzer::analyze($registry, $sourceFiles, $availableStyles);

        return [
            'source_path' => '/assets/theme.css',
            'token_selectors' => $selectors,
            'available_styles' => $availableStyles,
            'focus_tokens' => ['bg', 'panel', 'text', 'muted', 'line', 'accent', 'font_sans', 'style_content_bg'],
            'theme_registry' => $registry,
            'findings' => $analysis['findings'],
            'health_score' => $analysis['health_score'],
            'preview_only' => true,
            'write_enabled' => false,
        ];
    }

    public static function resolveAvailableThemeStyles(): array
    {
        $servicePath = APP_ROOT . '/apps/Shell/Services/ThemePreferenceService.php';
        if (is_file($servicePath)) {
            require_once $servicePath;
        }

        if (class_exists('\\Apps\\Shell\\Services\\ThemePreferenceService')) {
            $styles = \Apps\Shell\Services\ThemePreferenceService::availableColorStyles();
            if (is_array($styles) && $styles !== []) {
                return $styles;
            }
        }

        return [];
    }

    public static function resolveCssLiveEditorThemeOptions(): array
    {
        $servicePath = APP_ROOT . '/apps/Shell/Services/ThemePreferenceService.php';
        if (is_file($servicePath)) {
            require_once $servicePath;
        }

        if (class_exists('\\Apps\\Shell\\Services\\ThemePreferenceService')) {
            $options = \Apps\Shell\Services\ThemePreferenceService::themeChoices();
            if (is_array($options) && $options !== []) {
                return [
                    'options' => $options,
                    'available' => true,
                    'runtime_preference' => \Apps\Shell\Services\ThemePreferenceService::defaultPreference(),
                ];
            }
        }

        $runtimePreference = function_exists('default_theme_preference')
            ? trim((string)default_theme_preference())
            : '';

        return [
            'options' => $runtimePreference !== '' ? [$runtimePreference => $runtimePreference] : [],
            'available' => false,
            'runtime_preference' => $runtimePreference,
        ];
    }

    public static function resolveThemeSourceFiles(): array
    {
        $themesRoot = APP_ROOT . '/resources/themes';
        $manifestPath = $themesRoot . '/theme-manifest.json';
        if (!is_dir($themesRoot)) {
            return [];
        }

        $manifestSources = [];
        $disabledIds = [];
        $disabledPaths = [];
        if (is_file($manifestPath)) {
            $raw = @file_get_contents($manifestPath);
            $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            if (is_array($decoded) && is_array($decoded['sources'] ?? null)) {
                $manifestSources = $decoded['sources'];
            }
        }

        $sources = [];
        $includedPaths = [];
        foreach ($manifestSources as $source) {
            if (!is_array($source)) {
                continue;
            }

            $id = strtolower(trim((string)($source['id'] ?? '')));
            $path = self::normalizeThemeSourcePath((string)($source['path'] ?? ''));
            $kind = strtolower(trim((string)($source['kind'] ?? '')));
            $enabled = !empty($source['enabled']);
            if ($id === '' || $path === '') {
                continue;
            }
            if (!$enabled) {
                $disabledIds[$id] = true;
                $disabledPaths[$path] = true;
                continue;
            }

            $absolutePath = $themesRoot . '/' . $path;
            if (!self::isSafeThemeSourcePath($themesRoot, $absolutePath)) {
                continue;
            }

            $sources[] = [
                'id' => $id,
                'path' => $path,
                'label' => self::formatThemeTokenLabelPart($id),
                'kind' => $kind !== '' ? $kind : 'style',
                'absolute_path' => $absolutePath,
            ];
            $includedPaths[$path] = true;
        }

        $iter = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($themesRoot, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );
        $normalizedRoot = rtrim(str_replace('\\', '/', $themesRoot), '/');
        foreach ($iter as $fileInfo) {
            if (!$fileInfo instanceof \SplFileInfo || !$fileInfo->isFile()) {
                continue;
            }
            if (strtolower((string)$fileInfo->getExtension()) !== 'css') {
                continue;
            }

            $absolutePath = str_replace('\\', '/', (string)$fileInfo->getPathname());
            if (!str_starts_with($absolutePath, $normalizedRoot . '/')) {
                continue;
            }
            $path = self::normalizeThemeSourcePath(substr($absolutePath, strlen($normalizedRoot) + 1));
            $id = strtolower(str_replace('/', '.', preg_replace('/\.css$/i', '', $path) ?? ''));
            if (
                $path === ''
                || $id === ''
                || isset($includedPaths[$path])
                || isset($disabledPaths[$path])
                || isset($disabledIds[$id])
            ) {
                continue;
            }

            $sources[] = [
                'id' => $id,
                'path' => $path,
                'label' => self::formatThemeTokenLabelPart(str_replace('.', ' ', $id)),
                'kind' => 'custom',
                'absolute_path' => $absolutePath,
            ];
            $includedPaths[$path] = true;
        }

        return $sources;
    }

    public static function normalizeThemeSourcePath(string $path): string
    {
        return ltrim(str_replace('\\', '/', trim($path)), '/');
    }

    public static function isSafeThemeSourcePath(string $themesRoot, string $absolutePath): bool
    {
        $root = realpath($themesRoot);
        $resolved = realpath($absolutePath);
        if (!is_string($root) || !is_string($resolved) || !is_file($resolved)) {
            return false;
        }

        $normalizedRoot = rtrim(str_replace('\\', '/', $root), '/') . '/';
        $normalizedPath = str_replace('\\', '/', $resolved);
        return str_starts_with($normalizedPath, $normalizedRoot)
            && strtolower((string)pathinfo($normalizedPath, PATHINFO_EXTENSION)) === 'css';
    }

    public static function readThemeSourceTokenSelectors(array $sources): array
    {
        $selectors = [];
        $countsBySelector = [];
        foreach ($sources as $source) {
            $sourcePath = (string)($source['absolute_path'] ?? '');
            if ($sourcePath === '' || !is_file($sourcePath)) {
                continue;
            }

            $css = @file_get_contents($sourcePath);
            if (!is_string($css) || $css === '') {
                continue;
            }

            $matches = [];
            preg_match_all(
                '/(*NO_JIT)(?P<selector>(?::root|\[[^\]]+\](?:\[[^\]]+\])?))\s*\{(?P<body>(?:[^{}]|(?:\{[^{}]*\}))*)\}/s',
                $css,
                $matches,
                PREG_SET_ORDER
            );

            foreach ($matches as $entry) {
                $selector = trim((string)($entry['selector'] ?? ''));
                $body = (string)($entry['body'] ?? '');
                if ($selector === '' || $body === '') {
                    continue;
                }

                $tokenMap = [];
                $tokenMatches = [];
                preg_match_all('/--([a-z0-9_-]+)\s*:\s*([^;]+);/i', $body, $tokenMatches, PREG_SET_ORDER);
                foreach ($tokenMatches as $tokenMatch) {
                    $tokenName = strtolower(trim((string)($tokenMatch[1] ?? '')));
                    $tokenValue = trim((string)($tokenMatch[2] ?? ''));
                    if ($tokenName !== '' && $tokenValue !== '') {
                        $tokenMap[$tokenName] = $tokenValue;
                    }
                }
                if ($tokenMap === []) {
                    continue;
                }

                $themeName = 'default';
                $colorStyle = 'base';
                if (preg_match('/data-theme="([^"]+)"/i', $selector, $themeMatch) === 1) {
                    $themeName = strtolower(trim((string)($themeMatch[1] ?? 'default')));
                }
                if (preg_match('/data-color-style="([^"]+)"/i', $selector, $styleMatch) === 1) {
                    $colorStyle = strtolower(trim((string)($styleMatch[1] ?? 'base')));
                }

                $normalizedSelector = strtolower(trim(preg_replace('/\s+/', ' ', $selector)));
                $countsBySelector[$normalizedSelector] = ($countsBySelector[$normalizedSelector] ?? 0) + 1;
                $blockIndex = $countsBySelector[$normalizedSelector];
                $sourceLabel = trim((string)($source['label'] ?? ''));

                $labelMeta = self::classifyThemeSourceSelectorLabel(
                    $normalizedSelector,
                    $themeName,
                    $colorStyle,
                    $blockIndex,
                    $sourceLabel
                );

                $selectors[] = [
                    'selector' => $selector,
                    'theme' => $themeName,
                    'style' => $colorStyle,
                    'label' => $sourceLabel !== '' ? $sourceLabel : $selector,
                    'label_key' => $labelMeta['key'],
                    'label_value' => $labelMeta['value'],
                    'tokens' => $tokenMap,
                    'block_index' => $blockIndex,
                    'source_id' => (string)($source['id'] ?? ''),
                    'source_path' => 'resources/themes/' . (string)($source['path'] ?? ''),
                    'source_label' => $sourceLabel,
                    'source_kind' => (string)($source['kind'] ?? ''),
                ];
            }
        }

        return $selectors;
    }

    public static function classifyThemeSourceSelectorLabel(
        string $normalizedSelector,
        string $themeName,
        string $colorStyle,
        int $blockIndex,
        string $sourceLabel
    ): array {
        if ($normalizedSelector === ':root') {
            return ['key' => $blockIndex === 1 ? 'selector_global_defaults' : 'selector_safe_area', 'value' => ''];
        }
        if ($colorStyle === 'base') {
            return [
                'key' => 'selector_named_tokens',
                'value' => $sourceLabel !== '' ? $sourceLabel : self::formatThemeTokenLabelPart($themeName),
            ];
        }
        if ($themeName === 'default') {
            return ['key' => 'selector_system_tokens', 'value' => ''];
        }

        return ['key' => 'selector_named_tokens', 'value' => self::formatThemeTokenLabelPart($themeName)];
    }

    public static function readThemeTokenSelectors(string $themeCssPath): array
    {
        if (!is_file($themeCssPath)) {
            return [];
        }

        $css = @file_get_contents($themeCssPath);
        if (!is_string($css) || $css === '') {
            return [];
        }

        $matches = [];
        preg_match_all(
            '/(*NO_JIT)(?P<selector>(?::root|\[[^\]]+\](?:\[[^\]]+\])?))\s*\{(?P<body>(?:[^{}]|(?:\{[^{}]*\}))*)\}/s',
            $css,
            $matches,
            PREG_SET_ORDER
        );

        $selectors = [];
        $countsBySelector = [];
        foreach ($matches as $entry) {
            $selector = trim((string)($entry['selector'] ?? ''));
            $body = (string)($entry['body'] ?? '');
            if ($selector === '' || $body === '') {
                continue;
            }

            $tokenMap = [];
            $tokenMatches = [];
            preg_match_all('/--([a-z0-9_-]+)\s*:\s*([^;]+);/i', $body, $tokenMatches, PREG_SET_ORDER);
            foreach ($tokenMatches as $tokenMatch) {
                $tokenName = strtolower(trim((string)($tokenMatch[1] ?? '')));
                $tokenValue = trim((string)($tokenMatch[2] ?? ''));
                if ($tokenName === '' || $tokenValue === '') {
                    continue;
                }
                $tokenMap[$tokenName] = $tokenValue;
            }

            if ($tokenMap === []) {
                continue;
            }

            $themeName = 'default';
            $colorStyle = 'base';
            if (preg_match('/data-theme="([^"]+)"/i', $selector, $themeMatch) === 1) {
                $themeName = strtolower(trim((string)($themeMatch[1] ?? 'default')));
            }
            if (preg_match('/data-color-style="([^"]+)"/i', $selector, $styleMatch) === 1) {
                $colorStyle = strtolower(trim((string)($styleMatch[1] ?? 'base')));
            }

            $normalizedSelector = strtolower(trim(preg_replace('/\s+/', ' ', $selector)));
            if (!isset($countsBySelector[$normalizedSelector])) {
                $countsBySelector[$normalizedSelector] = 0;
            }
            $countsBySelector[$normalizedSelector]++;
            $blockIndex = $countsBySelector[$normalizedSelector];

            $purposeSuffix = '';
            if ($normalizedSelector === ':root' && $blockIndex === 2) {
                $purposeSuffix = ' / Safe Area';
            } elseif ($blockIndex > 1) {
                $purposeSuffix = ' #' . $blockIndex;
            }

            $selectors[] = [
                'selector' => $selector,
                'theme' => $themeName,
                'style' => $colorStyle,
                'label' => self::formatThemeTokenSelectorLabel($normalizedSelector, $themeName, $colorStyle, $blockIndex),
                'tokens' => $tokenMap,
                'block_index' => $blockIndex,
            ];
        }

        return $selectors;
    }

    public static function formatThemeTokenSelectorLabel(string $normalizedSelector, string $themeName, string $colorStyle, int $blockIndex): string
    {
        if ($normalizedSelector === ':root') {
            return $blockIndex === 1
                ? 'Foundation Tokens / Global Defaults'
                : 'Foundation Tokens / Safe Area';
        }

        $themeLabel = self::formatThemeTokenLabelPart($themeName);
        $styleLabel = self::formatThemeTokenLabelPart($colorStyle);

        if ($themeName === 'default' && $colorStyle === 'liquid-glass') {
            return 'System / Liquid Glass';
        }

        if ($themeName === 'default') {
            return 'Global ' . $styleLabel . ' Tokens';
        }

        if ($colorStyle === 'base') {
            return $themeLabel . ' / Base Tokens';
        }

        return $themeLabel . ' / ' . $styleLabel;
    }

    public static function formatThemeTokenLabelPart(string $value): string
    {
        $words = preg_split('/[-_\s]+/', strtolower(trim($value))) ?: [];
        $label = [];
        foreach ($words as $word) {
            if ($word === '') {
                continue;
            }
            $label[] = strtoupper(substr($word, 0, 1)) . substr($word, 1);
        }
        return $label !== [] ? implode(' ', $label) : 'Default';
    }
}
