<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

use App\Core\Router;

/**
 * Responsibility: Studio landing/home context construction
 * (extracted Pass 273 from StudioController; behavior verbatim).
 * Read-only view-model assembly: customization-studio landing
 * model (capability inventory + style tools), governed-tool home
 * cards, global library context, and studio data-contract /
 * dependency-graph contexts. HTTP handling, authorization guards
 * and rendering stay in StudioController, which keeps delegating
 * facades.
 */
final class StudioLandingContextService
{
    public static function buildCustomizationStudioLandingModel(): array
    {
        $capabilityInventory = \Apps\Studio\Tools\CustomizationStudio\Services\CustomizationStudioCapabilityInventory::inventoryWithDiagnostics();

        return [
            'runtime_status' => 'disabled_preview_skeleton',
            'capability_inventory' => $capabilityInventory,
            'style_tools' => [
                // Theme System
                [
                    'key' => 'theme_doctor',
                    'name_key' => 'style_tool_theme_doctor',
                    'desc_key' => 'style_tool_theme_doctor_desc',
                    'href' => '/apps/studio/tools/customization-studio/diagnose/theme-doctor',
                    'status_key' => 'style_tools_status_readonly',
                    'group' => 'theme_system',
                ],
                [
                    'key' => 'style_compliance',
                    'name_key' => 'style_tool_style_compliance',
                    'desc_key' => 'style_tool_style_compliance_desc',
                    'href' => '/apps/studio/tools/customization-studio/diagnose/style-compliance',
                    'status_key' => 'style_tools_status_available',
                    'group' => 'theme_system',
                ],
                [
                    'key' => 'css_token_editor',
                    'name_key' => 'style_tool_css_token_editor',
                    'desc_key' => 'style_tool_css_token_editor_desc',
                    'href' => '/apps/studio/tools/customization-studio/design-system/tokens',
                    'status_key' => 'style_tools_status_governed',
                    'group' => 'theme_system',
                ],
                [
                    'key' => 'token_impact_explorer',
                    'name_key' => 'style_tool_token_impact_explorer',
                    'desc_key' => 'style_tool_token_impact_explorer_desc',
                    'href' => '/apps/studio/tools/customization-studio/diagnose/token-impact-explorer',
                    'status_key' => 'style_tools_status_available',
                    'group' => 'theme_system',
                ],
                // CSS Authoring & Inspection
                [
                    'key' => 'css_live_editor',
                    'name_key' => 'style_tool_css_live_editor',
                    'desc_key' => 'style_tool_css_live_editor_desc',
                    'href' => '/apps/studio/tools/customization-studio/advanced/css-live-editor',
                    'status_key' => 'style_tools_status_planned',
                    'group' => 'css_authoring',
                ],
                [
                    'key' => 'css_selector_tool',
                    'name_key' => 'style_tool_css_selector_tool',
                    'desc_key' => 'style_tool_css_selector_tool_desc',
                    'href' => '/apps/studio/tools/customization-studio/diagnose/css-selector-inspector',
                    'status_key' => 'style_tools_status_planned',
                    'group' => 'css_authoring',
                ],
                // Visual Customization
                [
                    'key' => 'visual_customizer',
                    'name_key' => 'style_tool_visual_customizer',
                    'desc_key' => 'style_tool_visual_customizer_desc',
                    'href' => '/apps/studio/tools/customization-studio/visual-customizer',
                    'status_key' => 'style_tools_status_disabled',
                    'group' => 'visual_customization',
                ],
                [
                    'key' => 'special_effects',
                    'name_key' => 'style_tool_special_effects',
                    'desc_key' => 'style_tool_special_effects_desc',
                    'href' => '/apps/studio/tools/customization-studio/effects',
                    'status_key' => 'style_tools_status_readonly',
                    'group' => 'visual_customization',
                ],
            ],
            'subtools' => [
                [
                    'key' => 'special_effects',
                    'title_key' => 'subtool_special_effects',
                    'description_key' => 'subtool_special_effects_desc',
                    'href' => '/apps/studio/tools/customization-studio/effects',
                    'is_enabled' => true,
                ],
                [
                    'key' => 'visual_customizer',
                    'title_key' => 'subtool_visual_customizer',
                    'description_key' => 'subtool_visual_customizer_desc',
                    'href' => '/apps/studio/tools/customization-studio/visual-customizer',
                    'is_enabled' => true,
                ],
                [
                    'key' => 'theme_manager',
                    'title_key' => 'subtool_theme_manager',
                    'description_key' => 'subtool_theme_manager_desc',
                    'href' => '',
                    'is_enabled' => false,
                ],
                [
                    'key' => 'component_style_editor',
                    'title_key' => 'subtool_component_style_editor',
                    'description_key' => 'subtool_component_style_editor_desc',
                    'href' => '',
                    'is_enabled' => false,
                ],
                [
                    'key' => 'layout_style_editor',
                    'title_key' => 'subtool_layout_style_editor',
                    'description_key' => 'subtool_layout_style_editor_desc',
                    'href' => '',
                    'is_enabled' => false,
                ],
                [
                    'key' => 'motion_style_editor',
                    'title_key' => 'subtool_motion_style_editor',
                    'description_key' => 'subtool_motion_style_editor_desc',
                    'href' => '',
                    'is_enabled' => false,
                ],
                [
                    'key' => 'visualization_style_editor',
                    'title_key' => 'subtool_visualization_style_editor',
                    'description_key' => 'subtool_visualization_style_editor_desc',
                    'href' => '',
                    'is_enabled' => false,
                ],
                [
                    'key' => 'print_style_editor',
                    'title_key' => 'subtool_print_style_editor',
                    'description_key' => 'subtool_print_style_editor_desc',
                    'href' => '',
                    'is_enabled' => false,
                ],
                [
                    'key' => 'advanced_css_tool',
                    'title_key' => 'subtool_advanced_css_tool',
                    'description_key' => 'subtool_advanced_css_tool_desc',
                    'href' => '',
                    'is_enabled' => false,
                ],
            ],
        ];
    }

    public static function homeCards(): array
    {
        $cards = [];
        $tools = StudioToolPresentationService::decorateTools(StudioGovernedToolRegistryService::listTools());
        foreach ($tools as $tool) {
            if (empty($tool['visible_on_home'])) {
                continue;
            }

            $toolKey = trim((string)($tool['key'] ?? ''));
            $status = trim((string)($tool['status'] ?? 'planned'));
            $isEnabled = StudioToolInstancePolicyService::isEnabled($toolKey, $tool);
            $statusKey = 'studio_home_status_enabled';
            if (!$isEnabled) {
                $statusKey = 'studio_home_status_disabled';
            } elseif (!empty($tool['placeholder']) || $status === 'planned') {
                $statusKey = 'studio_home_status_placeholder';
            } elseif (in_array($status, ['read_only', 'inspection', 'available'], true) && empty($tool['can_modify'])) {
                $statusKey = 'studio_home_status_inspection_only';
            } elseif (!in_array($status, ['active', 'available'], true)) {
                $statusKey = 'studio_home_status_migrating';
            }

            $cards[] = [
                'id' => $toolKey,
                'tool_key' => $toolKey,
                'display_name' => (string)($tool['display_name'] ?? $tool['name'] ?? $toolKey),
                'description' => (string)($tool['description'] ?? ''),
                'home_group' => (string)($tool['home_group'] ?? 'governance'),
                'status_key' => $statusKey,
                'href' => $isEnabled ? (string)($tool['canonical_route'] ?? '') : '',
                'is_enabled' => $isEnabled,
            ];
        }

        $cards = array_merge($cards, [
            [
                'id' => 'workflow_analyze',
                'name_key' => 'studio_home_workflow_analyze',
                'desc_key' => 'studio_home_workflow_analyze_desc',
                'home_group' => 'workflow',
                'href' => '/apps/studio/workflow/analyze',
            ],
            [
                'id' => 'workflow_changes',
                'name_key' => 'studio_home_workflow_changes',
                'desc_key' => 'studio_home_workflow_changes_desc',
                'home_group' => 'workflow',
                'href' => '/apps/studio/workflow/changes',
            ],
            [
                'id' => 'workflow_apply',
                'name_key' => 'studio_home_workflow_apply',
                'desc_key' => 'studio_home_workflow_apply_desc',
                'home_group' => 'workflow',
                'href' => '/apps/studio/workflow/apply',
            ],
            [
                'id' => 'legacy_all_in_one',
                'name_key' => 'studio_home_legacy',
                'desc_key' => 'studio_home_legacy_desc',
                'home_group' => 'migration',
                'status_key' => 'studio_home_status_migrating',
                'href' => '/apps/studio/legacy',
            ],
        ]);

        foreach ($cards as &$card) {
            if (array_key_exists('is_enabled', $card)) {
                continue;
            }
            $toolKey = trim((string)($card['tool_key'] ?? ''));
            $isEnabled = true;
            if ($toolKey !== '') {
                $isEnabled = StudioToolInstancePolicyService::isEnabled($toolKey);
            }

            $card['is_enabled'] = $isEnabled;
            $card['status_key'] = $isEnabled
                ? (string)($card['status_key'] ?? 'studio_home_status_enabled')
                : 'studio_home_status_disabled';
            if (!$isEnabled) {
                $card['href'] = '';
            }
        }
        unset($card);

        return $cards;
    }

    public static function buildGlobalLibraryContext(Router $router, array $query): array
    {
        $library = AppStudioRegistryService::buildGlobalLibrary($router->listRoutes());
        $selectedId = trim((string)($query['library_item'] ?? ''));
        return [
            'library' => $library,
            'selected' => AppStudioRegistryService::findNodeById($library, $selectedId),
            'selected_id' => $selectedId,
        ];
    }

    public static function buildStudioDataContractContext(array $inputs, ?array $bundle = null, array $importModel = []): array
    {
        $resolvedBundle = is_array($bundle) ? $bundle : GuiStudioService::decodeStructuredBundlePayload($inputs);
        return StudioDataContractService::extract($resolvedBundle, $importModel);
    }

    public static function buildStudioDependencyGraphContext(array $inputs, array $dataContract, ?array $bundle = null): array
    {
        $resolvedBundle = is_array($bundle) ? $bundle : GuiStudioService::decodeStructuredBundlePayload($inputs);
        return StudioDependencyGraphService::build($resolvedBundle, $dataContract);
    }
}
