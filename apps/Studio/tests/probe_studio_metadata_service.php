<?php
declare(strict_types=1);

/**
 * Database-free characterization probe for the 3C-01 Studio metadata
 * extraction. Compares the retained GuiStudioService facade with the
 * extracted StudioMetadataService and covers normal, missing and malformed
 * template inputs.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Studio/Services/StudioMetadataService.php';
require_once $root . '/apps/Studio/Services/GuiStudioService.php';

use Apps\Studio\Services\GuiStudioService;
use Apps\Studio\Services\StudioMetadataService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

// ── Normal templates ──
$templates = StudioMetadataService::loadTemplates();
$check(count($templates) === 6, 'six templates are loaded');
$check($templates['app_manifest'] === (string)file_get_contents(APP_ROOT . '/apps/Studio/Templates/app_manifest.placeholder.json'), 'template content matches the canonical file');
$check($templates['studio_project'] !== '', 'studio project template is non-empty');
$check($templates === GuiStudioService::loadTemplates(), 'facade parity: loadTemplates');

$check(StudioMetadataService::studioProjectModel() === GuiStudioService::studioProjectModel(), 'facade parity: studioProjectModel');
$projectModel = StudioMetadataService::studioProjectModel();
$check(is_array($projectModel['project']) && $projectModel['storage'] === 'session_only' && $projectModel['writes_enabled'] === false, 'project model stays session-only and non-writing');

$check(StudioMetadataService::templateLibrary() === GuiStudioService::templateLibrary(), 'facade parity: templateLibrary');
$check(StudioMetadataService::templateLibrary() !== [], 'template registry yields at least one template');

$check(StudioMetadataService::draftLifecycle() === GuiStudioService::draftLifecycle(), 'facade parity: draftLifecycle');
$check(count(StudioMetadataService::draftLifecycle()) === 9, 'draft lifecycle exposes nine states');

// ── Missing files ──
$fixture = sys_get_temp_dir() . '/studio-meta-' . bin2hex(random_bytes(4));
mkdir($fixture . '/Templates', 0775, true);
$check(StudioMetadataService::readTemplateFile($fixture, '/Templates/', 'missing.json') === '', 'missing template file yields the empty-string fallback');

// ── Malformed JSON ──
$check(StudioMetadataService::decodeTemplateObject('{not-json') === [], 'malformed JSON yields the empty-array fallback');
$check(StudioMetadataService::decodeTemplateObject('') === [], 'empty content yields the empty-array fallback');
$check(StudioMetadataService::decodeTemplateObject('{"templates":[{"id":1}]}') !== [], 'valid JSON object is decoded');

file_put_contents($fixture . '/Templates/bad.json', '{not-json');
$rawBad = StudioMetadataService::readTemplateFile($fixture, '/Templates/', 'bad.json');
$check($rawBad === '{not-json' && StudioMetadataService::decodeTemplateObject($rawBad) === [], 'malformed template file falls back safely');

// Cleanup
unlink($fixture . '/Templates/bad.json');
rmdir($fixture . '/Templates');
rmdir($fixture);

echo "\nStudio metadata characterization: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
