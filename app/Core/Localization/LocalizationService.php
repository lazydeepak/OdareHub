<?php
declare(strict_types=1);

namespace App\Core\Localization;

class LocalizationService {
    private static ?array $translations = null;
    private static string $currentLocale = 'en_US';

    public static function load(string $locale, ?string $path = null): void {
        self::$currentLocale = $locale;
        $dir = $path ?? __DIR__ . '/../../Locale';
        // Locale files are keyed by base language (en.php, ja.php, ne.php);
        // accept regional ids such as en_US by falling back to the base.
        $candidates = [$locale];
        $base = strtok($locale, '_-');
        if ($base !== false && $base !== $locale) {
            $candidates[] = $base;
        }
        $file = '';
        foreach ($candidates as $candidate) {
            $candidateFile = rtrim($dir, DIRECTORY_SEPARATOR) . '/' . $candidate . '.php';
            if (file_exists($candidateFile)) {
                $file = $candidateFile;
                break;
            }
        }
        if ($file === '') {
            $file = rtrim($dir, DIRECTORY_SEPARATOR) . '/' . $locale . '.php';
        }
        if (file_exists($file)) {
            $translations = include $file;
            if (is_array($translations)) {
                self::$translations = $translations;
            } else {
                self::$translations = [];
            }
        } else {
            self::$translations = [];
        }
    }

    public static function translate(string $key, ?string $locale = null, string $default = ''): string {
        $locale = $locale ?? self::$currentLocale;
        if (self::$translations === null || $locale !== self::$currentLocale) {
            self::load($locale);
        }
        // Canonical locale files are flat maps keyed by the full dotted key.
        if (array_key_exists($key, self::$translations)) {
            return (string)self::$translations[$key];
        }
        $parts = explode('.', $key);
        $value = self::$translations;
        foreach ($parts as $part) {
            if (is_array($value) && array_key_exists($part, $value)) {
                $value = $value[$part];
            } else {
                return $default ?: $key;
            }
        }
        return (string)$value;
    }
}
