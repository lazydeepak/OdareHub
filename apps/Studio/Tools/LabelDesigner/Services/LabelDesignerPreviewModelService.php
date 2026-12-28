<?php

declare(strict_types=1);

namespace Apps\Studio\Tools\LabelDesigner\Services;

use App\Core\Auth;
use Apps\Studio\Tools\LabelDesigner\Services\LabelDesignerContextCreateService;
use Apps\Studio\Tools\LabelDesigner\Services\LabelDesignerDataSourceDiscoveryService;
use Apps\Studio\Tools\LabelDesigner\Services\LabelDesignerDiscoveryService;
use Apps\Studio\Tools\LabelDesigner\Services\LabelDesignerPreviewRendererService;
use Apps\Studio\Tools\LabelDesigner\Services\LabelDesignerResourceDiagnosticsService;
use Apps\Studio\Tools\LabelDesigner\Services\LabelDesignerResourceMetadataService;
use Apps\Studio\Tools\LabelDesigner\Services\LabelDesignerResourceReadinessService;
use Apps\Studio\Tools\LabelDesigner\Services\LabelDesignerRuleCreateService;
use Apps\Studio\Tools\LabelDesigner\Services\LabelDesignerRuntimeDryRunValidator;
use Apps\Studio\Tools\LabelDesigner\Services\LabelDesignerTemplatePreviewService;

/**
 * Responsibility: Studio label-designer preview model construction
 * (extracted Pass 272 from StudioController; behavior verbatim).
 * Read-only view-model assembly: resolves the requested workspace
 * (with aliases), consumes label-designer session flash/preview
 * state, composes discovery, readiness, diagnostics and dry-run
 * outputs from the LabelDesigner services, and carries the CSRF
 * token for forms. HTTP handling, authorization guards and
 * rendering stay in StudioController, which keeps delegating
 * facades.
 */
final class LabelDesignerPreviewModelService
{
    public static function labelDesignerWorkspaceAliases(): array
    {
        return [
            'contexts' => 'build',
            'templates' => 'build',
            'maintenance' => 'governance',
        ];
    }

    public static function resolveLabelDesignerWorkspace(string $workspace): string
    {
        $workspace = trim($workspace);
        $workspaceAliases = self::labelDesignerWorkspaceAliases();
        $workspace = $workspaceAliases[$workspace] ?? $workspace;
        $validWorkspaces = ['overview', 'build', 'rules', 'preview', 'governance'];
        return in_array($workspace, $validWorkspaces, true) ? $workspace : 'overview';
    }

    public static function buildLabelDesignerPreviewModel(): array
    {
        $requestedWorkspace = isset($_GET['workspace']) ? trim((string)$_GET['workspace']) : 'overview';
        $owner = isset($_GET['owner']) ? trim((string)$_GET['owner']) : '';
        $purpose = isset($_GET['purpose']) ? trim((string)$_GET['purpose']) : 'Product Label';
        $source = isset($_GET['source']) ? trim((string)$_GET['source']) : '';
        $contextKey = isset($_GET['context_key']) ? trim((string)$_GET['context_key']) : '';
        $fields = isset($_GET['fields']) && is_array($_GET['fields']) ? $_GET['fields'] : [];
        $viewResource = isset($_GET['view_resource']) ? trim((string)$_GET['view_resource']) : '';
        $viewResourceContextKey = isset($_GET['context_key']) && $viewResource === 'context' ? trim((string)$_GET['context_key']) : '';
        $viewResourceTemplateKey = isset($_GET['template_key']) && $viewResource === 'template' ? trim((string)$_GET['template_key']) : '';
        $templateContext = isset($_GET['template_context']) ? trim((string)$_GET['template_context']) : '';
        $templateSize = isset($_GET['template_size']) ? trim((string)$_GET['template_size']) : '100x50_mm';
        $templateFields = isset($_GET['template_fields']) && is_array($_GET['template_fields']) ? $_GET['template_fields'] : [];
        $ruleContextId = isset($_GET['rule_context_id']) ? trim((string)$_GET['rule_context_id']) : '';
        $ruleTemplateId = isset($_GET['rule_template_id']) ? trim((string)$_GET['rule_template_id']) : '';
        $ruleKey = isset($_GET['rule_key']) ? trim((string)$_GET['rule_key']) : '';
        $ruleConditionField = isset($_GET['rc_condition_field']) ? trim((string)$_GET['rc_condition_field']) : '';
        $ruleOperator = isset($_GET['rc_operator']) ? trim((string)$_GET['rc_operator']) : 'equals';
        $ruleConditionValue = isset($_GET['rc_condition_value']) ? trim((string)$_GET['rc_condition_value']) : '';
        $ruleEffectType = isset($_GET['rc_effect_type']) ? trim((string)$_GET['rc_effect_type']) : 'show_warning';
        $ruleEffectTarget = isset($_GET['rc_effect_target']) ? trim((string)$_GET['rc_effect_target']) : '';
        $ruleEffectValue = isset($_GET['rc_effect_value']) ? trim((string)$_GET['rc_effect_value']) : '';
        $ruleEnabled = isset($_GET['rule_enabled']) ? trim((string)$_GET['rule_enabled']) : 'yes';
        $ruleValidationRequested = isset($_GET['rule_preview']) && (string)$_GET['rule_preview'] === '1';
        $viewRule = isset($_GET['view_rule']) ? trim((string)$_GET['view_rule']) : '';
        $previewGetContextKey = isset($_GET['context_key']) ? trim((string)$_GET['context_key']) : '';
        $previewGetTemplateKey = isset($_GET['template_key']) ? trim((string)$_GET['template_key']) : '';
        $previewRulesEnabled = isset($_GET['rules_enabled']) ? trim((string)$_GET['rules_enabled']) : '';

        $dataSourceDiscovery = LabelDesignerDataSourceDiscoveryService::discover(
            $owner !== '' ? $owner : null
        );
        $selectedOwnerKey = trim((string)($dataSourceDiscovery['selected_owner_key'] ?? ''));

        $contextCreatePreview = LabelDesignerContextCreateService::buildPreview([
            'owner' => $selectedOwnerKey,
            'purpose' => $purpose,
            'source' => $source,
            'context_key' => $contextKey,
            'fields' => $fields,
        ]);

        $templateCreatePreview = LabelDesignerTemplatePreviewService::buildPreview([
            'template_context' => $templateContext,
            'template_size' => $templateSize,
            'template_fields' => $templateFields,
        ]);

        $ruleCreatePreview = LabelDesignerRuleCreateService::buildPreview([
            'owner_key' => $selectedOwnerKey,
            'validation_requested' => $ruleValidationRequested,
            'rule_context_id' => $ruleContextId,
            'rule_template_id' => $ruleTemplateId,
            'rule_key' => $ruleKey,
            'rc_condition_field' => $ruleConditionField,
            'rc_operator' => $ruleOperator,
            'rc_condition_value' => $ruleConditionValue,
            'rc_effect_type' => $ruleEffectType,
            'rc_effect_target' => $ruleEffectTarget,
            'rc_effect_value' => $ruleEffectValue,
            'rule_enabled' => $ruleEnabled,
        ]);

        $flash = isset($_SESSION['studio_label_designer_flash']) && is_array($_SESSION['studio_label_designer_flash'])
            ? $_SESSION['studio_label_designer_flash']
            : [];
        unset($_SESSION['studio_label_designer_flash']);

        $editDiagnostics = isset($_SESSION['studio_label_designer_edit_diagnostics']) && is_array($_SESSION['studio_label_designer_edit_diagnostics'])
            ? $_SESSION['studio_label_designer_edit_diagnostics']
            : [];
        unset($_SESSION['studio_label_designer_edit_diagnostics']);

        $previewResult = isset($_SESSION['studio_label_designer_preview']) && is_array($_SESSION['studio_label_designer_preview'])
            ? $_SESSION['studio_label_designer_preview']
            : [];
        unset($_SESSION['studio_label_designer_preview']);

        $ruleSandboxResult = isset($_SESSION['studio_label_designer_rule_sandbox']) && is_array($_SESSION['studio_label_designer_rule_sandbox'])
            ? $_SESSION['studio_label_designer_rule_sandbox']
            : [];
        unset($_SESSION['studio_label_designer_rule_sandbox']);

        $previewContextOptions = LabelDesignerPreviewRendererService::resolveContextOptionsFromDiscovery(
            LabelDesignerDiscoveryService::discover()
        );
        $previewTemplateOptions = LabelDesignerPreviewRendererService::resolveTemplateOptionsFromDiscovery(
            LabelDesignerDiscoveryService::discover()
        );

        $previewSelectedTemplateId = '';
        $previewSelectedContextId = '';

        // Honor GET params for preview deep-linking
        if ($previewGetContextKey !== '') {
            foreach ($previewContextOptions as $ctxOpt) {
                if ((string)($ctxOpt['context_key'] ?? '') === $previewGetContextKey) {
                    $previewSelectedContextId = (string)($ctxOpt['context_id'] ?? '');
                    break;
                }
            }
        }

        if ($previewGetTemplateKey !== '') {
            foreach ($previewTemplateOptions as $tplOpt) {
                if ((string)($tplOpt['template_key'] ?? '') === $previewGetTemplateKey) {
                    $previewSelectedTemplateId = (string)($tplOpt['template_id'] ?? '');
                    break;
                }
            }
        }

        // Fallback: auto-select first compatible template when no GET params
        if ($previewSelectedContextId === '' && $previewSelectedTemplateId === '') {
            $firstContext = $previewContextOptions[0] ?? [];
            if ($firstContext !== []) {
                $firstOwnerKey = (string)($firstContext['owner_key'] ?? '');
                $firstContextKey = (string)($firstContext['context_key'] ?? '');
                $compatibleTemplates = array_values(array_filter(
                    $previewTemplateOptions,
                    static fn (array $tpl): bool =>
                        (string)($tpl['owner_key'] ?? '') === $firstOwnerKey
                        && (string)($tpl['context_key'] ?? '') === $firstContextKey
                ));
                if (count($compatibleTemplates) === 1) {
                    $previewSelectedTemplateId = (string)($compatibleTemplates[0]['template_id'] ?? '');
                }
            }
        }

        // Normalize source: if the requested source is not in the candidate list for the selected owner, reset to empty
        $candidateSources = isset($dataSourceDiscovery['candidate_sources']) && is_array($dataSourceDiscovery['candidate_sources'])
            ? array_values(array_filter($dataSourceDiscovery['candidate_sources'], 'is_array'))
            : [];
        if ($source !== '') {
            $sourceValid = false;
            foreach ($candidateSources as $cs) {
                if ((string)($cs['source_name'] ?? '') === $source) {
                    $sourceValid = true;
                    break;
                }
            }
            if (!$sourceValid) {
                $source = '';
            }
        }

        // Build rule sandbox field list from preview resolved fields
        $ruleSandboxFields = isset($previewResult['resolved_fields']) && is_array($previewResult['resolved_fields'])
            ? array_values(array_filter($previewResult['resolved_fields'], 'is_array'))
            : [];

        $previewActiveRules = isset($previewResult['active_rules']) && is_array($previewResult['active_rules'])
            ? $previewResult['active_rules']
            : [];
        $previewRuleEvaluation = isset($previewResult['rule_evaluation']) && is_array($previewResult['rule_evaluation'])
            ? $previewResult['rule_evaluation']
            : [];
        $previewRuleCount = (int)($previewResult['rule_count'] ?? 0);
        $previewRuleMatchedCount = (int)($previewResult['rule_matched_count'] ?? 0);

        $resourceDiagnostics = LabelDesignerResourceDiagnosticsService::scanAll();
        $runtimeDryRun = LabelDesignerRuntimeDryRunValidator::validateSample();
        $runtimeDryRunMatrix = LabelDesignerRuntimeDryRunValidator::validateScenarioMatrix();

        $metadataAnalysis = LabelDesignerResourceMetadataService::analyzeAll();
        $migrationPreviewResult = isset($_SESSION['studio_label_designer_migration_preview']) && is_array($_SESSION['studio_label_designer_migration_preview'])
            ? $_SESSION['studio_label_designer_migration_preview']
            : [];
        unset($_SESSION['studio_label_designer_migration_preview']);

        $migrationApplyResult = isset($_SESSION['studio_label_designer_migration_apply']) && is_array($_SESSION['studio_label_designer_migration_apply'])
            ? $_SESSION['studio_label_designer_migration_apply']
            : [];
        unset($_SESSION['studio_label_designer_migration_apply']);

        return [
            // Reference implementation: Manufacturing QR Product Label
            'source_surfaces' => [
                '/apps/manufacturing/products/360?id={product_id}#output-labels',
                '/qr/product/label',
            ],
            'print_route' => '/qr/product/label',
            'scan_route_template' => '/qr/product/scan?product_id={product_id}&part_number={parts_number}',
            'defaults' => [
                'copies' => 8,
                'min_copies' => 1,
                'max_copies' => 48,
                'include_date' => true,
                'include_serial_number' => false,
                'include_machine_no' => true,
                'include_case_number' => true,
                'include_qty_per_case' => true,
                'include_case_spec' => true,
                'include_cases_per_pallet' => true,
            ],
            'field_order' => [
                'production_date',
                'serial_number',
                'machine_no',
                'case_number',
                'qty_per_case',
                'case_spec',
                'cases_per_pallet',
            ],
            'reference_implementation_name' => 'Manufacturing QR Product Label',
            'label_active_workspace' => self::resolveLabelDesignerWorkspace($requestedWorkspace),

            // Architecture data
            'architecture_owner_resource_paths' => [
                '{OwnerRoot}/Resources/labels/contexts/',
                '{OwnerRoot}/Resources/labels/templates/',
                '{OwnerRoot}/Resources/labels/rules/',
            ],
            'future_label_examples' => [
                'Product labels',
                'Pallet labels',
                'Case labels',
                'Part labels',
                'Material labels',
                'Bin/location labels',
                'Dispatch labels',
                'QC labels',
                'Asset labels',
                'Service/job labels',
            ],
            'resource_contracts' => [
                [
                    'name' => 'Label Context Resource',
                    'meaning' => 'Owner, business purpose, allowed fields, data source boundary, and print/use location.',
                    'path' => '{OwnerRoot}/Resources/labels/contexts/',
                ],
                [
                    'name' => 'Label Template Resource',
                    'meaning' => 'Visual layout and design bound to one label context.',
                    'path' => '{OwnerRoot}/Resources/labels/templates/',
                ],
                [
                    'name' => 'Label Rule Set Resource',
                    'meaning' => 'Reusable owner-owned conditional style and business presentation rules that contexts or templates may attach.',
                    'path' => '{OwnerRoot}/Resources/labels/rules/',
                ],
            ],
            'resource_examples' => [
                'manufacturing.pallet',
                'manufacturing.part',
                'inventory.bin_location',
                'lazypos.product_price',
                'dispatch.delivery_case',
            ],
            'label_resource_discovery' => $fullDiscovery = LabelDesignerDiscoveryService::discover(),
            'label_existing_contexts' => $existingContexts = self::loadExistingResources(
                $fullDiscovery,
                $selectedOwnerKey,
                'contexts'
            ),
            'label_existing_templates' => $existingTemplates = self::loadExistingResources(
                $fullDiscovery,
                $selectedOwnerKey,
                'templates'
            ),
            'label_selected_context' => $viewResource === 'context' && $viewResourceContextKey !== ''
                ? (function () use ($existingContexts, $viewResourceContextKey) {
                    foreach ($existingContexts as $ctx) {
                        if (is_array($ctx) && ((string)($ctx['context_key'] ?? '')) === $viewResourceContextKey) {
                            return $ctx;
                        }
                    }
                    return null;
                })()
                : null,
            'label_view_resource' => $viewResource,
            'label_selected_template' => $viewResource === 'template' && $viewResourceTemplateKey !== ''
                ? (function () use ($existingTemplates, $viewResourceTemplateKey) {
                    foreach ($existingTemplates as $tpl) {
                        if (is_array($tpl) && ((string)($tpl['template_key'] ?? '')) === $viewResourceTemplateKey) {
                            return $tpl;
                        }
                    }
                    return null;
                })()
                : null,
            'label_existing_rules' => $existingRules = self::loadExistingResources(
                $fullDiscovery,
                $selectedOwnerKey,
                'rules'
            ),
            'label_view_rule' => $viewRule,
            'label_selected_rule' => $viewRule !== ''
                ? (function () use ($existingRules, $viewRule) {
                    foreach ($existingRules as $rule) {
                        if (is_array($rule) && ((string)($rule['rule_key'] ?? '')) === $viewRule) {
                            return $rule;
                        }
                    }
                    return null;
                })()
                : null,
            'label_rule_summary' => (function () use ($viewRule, $existingRules) {
                if ($viewRule === '') {
                    return '';
                }
                $selected = null;
                foreach ($existingRules as $rule) {
                    if (is_array($rule) && ((string)($rule['rule_key'] ?? '')) === $viewRule) {
                        $selected = $rule;
                        break;
                    }
                }
                if ($selected === null) {
                    return '';
                }
                $parts = [];
                $conditions = isset($selected['conditions']) && is_array($selected['conditions']) ? $selected['conditions'] : [];
                $effects = isset($selected['effects']) && is_array($selected['effects']) ? $selected['effects'] : [];
                foreach ($conditions as $cond) {
                    if (is_array($cond)) {
                        $field = (string)($cond['field_key'] ?? '');
                        $op = (string)($cond['operator'] ?? '');
                        $val = (string)($cond['value'] ?? '');
                        $parts[] = 'When ' . $field . ' ' . str_replace('_', ' ', $op) . ($val !== '' ? ' "' . $val . '"' : '');
                    }
                }
                foreach ($effects as $eff) {
                    if (is_array($eff)) {
                        $type = (string)($eff['type'] ?? '');
                        $target = (string)($eff['target'] ?? '');
                        $value = (string)($eff['value'] ?? '');
                        $parts[] = $type . ($target !== '' ? ' "' . $value . '"' : '');
                    }
                }
                return implode(', ', $parts);
            })(),
            'label_data_source_discovery' => $dataSourceDiscovery,
            'label_context_create_preview' => $contextCreatePreview,
            'label_template_create_preview' => $templateCreatePreview,
            'label_rule_create_preview' => $ruleCreatePreview,
            'label_resource_readiness' => LabelDesignerResourceReadinessService::checkReadiness(),
            'label_designer_flash' => $flash,
            'label_edit_diagnostics' => $editDiagnostics,
            'label_preview_result' => $previewResult,
            'label_preview_context_options' => $previewContextOptions,
            'label_preview_template_options' => $previewTemplateOptions,
            'label_preview_selected_template_id' => $previewSelectedTemplateId,
            'label_preview_selected_context_id' => $previewSelectedContextId,
            'label_preview_rules_enabled' => $previewRulesEnabled === '1' ? '1' : '',
            'label_preview_active_rules' => $previewActiveRules,
            'label_preview_rule_evaluation' => $previewRuleEvaluation,
            'label_preview_rule_count' => $previewRuleCount,
            'label_preview_rule_matched_count' => $previewRuleMatchedCount,
            'label_rule_sandbox_result' => $ruleSandboxResult,
            'label_rule_sandbox_fields' => $ruleSandboxFields,
            'label_resource_diagnostics' => $resourceDiagnostics,
            'label_runtime_dry_run' => $runtimeDryRun,
            'label_runtime_dry_run_matrix' => $runtimeDryRunMatrix,
            'label_metadata_analysis' => $metadataAnalysis,
            'label_migration_preview' => $migrationPreviewResult,
            'label_migration_apply' => $migrationApplyResult,
            'csrf' => Auth::csrfToken(),
        ];
    }

    public static function loadExistingResources(array $fullDiscovery, string $ownerKey, string $type): array
    {
        if ($ownerKey === '') {
            return [];
        }

        $ownerData = null;
        foreach (($fullDiscovery['owners'] ?? []) as $owner) {
            if (is_array($owner) && strcasecmp((string)($owner['owner_key'] ?? ''), $ownerKey) === 0) {
                $ownerData = $owner;
                break;
            }
        }
        if ($ownerData === null) {
            return [];
        }

        $resources = isset($ownerData['resources'][$type]['files']) && is_array($ownerData['resources'][$type]['files'])
            ? $ownerData['resources'][$type]['files']
            : [];

        $result = [];
        foreach ($resources as $file) {
            $path = (string)($file['path'] ?? '');
            if ($path === '') {
                continue;
            }
            $fullPath = APP_ROOT . '/' . $path;
            $content = is_file($fullPath) ? @file_get_contents($fullPath) : null;
            if (!is_string($content)) {
                continue;
            }
            $data = @json_decode($content, true);
            if (!is_array($data)) {
                continue;
            }
            $result[] = $data;
        }
        return $result;
    }
}
