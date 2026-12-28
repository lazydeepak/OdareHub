<?php

declare(strict_types=1);

namespace Plugins\InjectionMolding\Controllers;

use App\Core\Auth;
use App\Core\View;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\InjectionMolding\Services\MoldMachineCompatibilityAssessmentService;
use Plugins\InjectionMolding\Services\MoldMaterialContextService;
use Plugins\InjectionMolding\Services\MoldProcessConfigurationCalculator;
use Plugins\InjectionMolding\Services\MoldProductionRequirementCalculator;
use Plugins\InjectionMolding\Services\MoldRevisionMutationException;
use Plugins\InjectionMolding\Services\MoldRevisionMutationService;
use Plugins\InjectionMolding\Services\MoldRevisionReadService;
use Apps\Catalog\Services\ProductOrganizationScope;

require_once __DIR__ . '/../Services/MoldRevisionReadService.php';
require_once __DIR__ . '/../Services/MoldMachineCompatibilityAssessmentService.php';
require_once __DIR__ . '/../Services/MoldMaterialContextService.php';
require_once __DIR__ . '/../Services/MoldProcessConfigurationCalculator.php';
require_once __DIR__ . '/../Services/MoldProductionRequirementCalculator.php';
require_once __DIR__ . '/../Services/MoldRevisionMutationService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';

/**
 * Responsibility: Mold-revision lifecycle surface — list/detail,
 * draft create/edit, compatibility/process/material assessments,
 * and guarded release/archive transitions for pinned revisions.
 * Layer: Plugins\InjectionMolding\Controllers
 * Dependencies: MoldRevisionReadService/MutationService,
 * compatibility + material-context + process/requirement
 * calculators, Catalog ProductOrganizationScope.
 * Authorization: organization-resolving context on every action;
 * routes additionally gate app access, `manufacturing.manage`
 * ACL, and CSRF on mutations (routes.php). Compatibility output is
 * technical assessment only — never production-readiness or
 * safety certification, and distinct from setup completion/QC.
 * Tables: part_molds / mold revisions via the mutation service.
 */
final class MoldRevisionController
{
    public static function index(View $view): void
    {
        $context = self::resolveContext($_GET['organization_id'] ?? null);
        $moldId = self::positiveId($_GET['mold_id'] ?? null);
        $query = self::queryText($_GET['q'] ?? null);
        $status = self::statusFilter($_GET['status'] ?? null);
        $durationHours = self::calculationDecimal($_GET['duration_hours'] ?? null);
        $targetGoodParts = self::calculationDecimal($_GET['target_good_parts'] ?? null);
        $productionAssumptions = [
            'yield_pct' => self::percentageInput($_GET['yield_pct'] ?? null),
            'utilization_pct' => self::percentageInput($_GET['utilization_pct'] ?? null),
            'shift_duration_hours' => self::calculationDecimal($_GET['shift_duration_hours'] ?? null),
            'operators_per_machine' => self::positiveIntInput($_GET['operators_per_machine'] ?? null),
            'available_machine_hours' => self::nonNegativeDecimalInput($_GET['available_machine_hours'] ?? null),
        ];
        $offset = self::nonNegativeInt($_GET['offset'] ?? null);
        $moldPage = ['rows' => [], 'has_more' => false, 'next_offset' => null, 'limit' => 50, 'offset' => $offset];
        $page = ['rows' => [], 'has_more' => false, 'next_offset' => null, 'limit' => 50, 'offset' => 0];
        $mold = null;
        $compatibility = MoldMachineCompatibilityAssessmentService::workspaceSummary(null, []);
        $processSummary = MoldProcessConfigurationCalculator::summarize([]);
        $calculation = MoldProcessConfigurationCalculator::calculate([], $durationHours, $targetGoodParts);
        $productionRequirement = MoldProductionRequirementCalculator::calculate([], null, []);
        $materialContext = MoldMaterialContextService::forRevision([], [], null);
        $readError = '';
        if ($context instanceof OrganizationMembershipContext) {
            try {
                $moldPage = MoldRevisionReadService::listMoldPage($context, $query, 50, $offset);
                if ($moldId !== null) {
                    $mold = MoldRevisionReadService::findMold($moldId, $context);
                    if ($mold !== null) {
                        $page = MoldRevisionReadService::listForMold(
                            $moldId,
                            $context,
                            50,
                            self::nonNegativeInt($_GET['revision_offset'] ?? null),
                            $status
                        );
                        $compatibility = MoldMachineCompatibilityAssessmentService::workspaceSummary(
                            $mold,
                            $page['rows']
                        );
                        $referenceRevision = $compatibility['reference_revision'] ?? null;
                        if (is_array($referenceRevision)) {
                            $processSummary = MoldProcessConfigurationCalculator::summarize($referenceRevision);
                            $calculation = MoldProcessConfigurationCalculator::calculate(
                                $referenceRevision,
                                $durationHours,
                                $targetGoodParts
                            );
                            $materialContext = MoldMaterialContextService::forRevision(
                                $mold,
                                $referenceRevision,
                                $context,
                                $targetGoodParts
                            );
                            $productionRequirement = MoldProductionRequirementCalculator::calculate(
                                $referenceRevision,
                                $targetGoodParts,
                                $productionAssumptions
                            );
                        }
                    }
                }
            } catch (\Throwable) {
                $readError = 'module.injection_molding.read_unavailable';
            }
        }

        $view->render('InjectionMolding::index.php', [
            'pageTitle' => t('module.injection_molding.title'),
            'context' => $context,
            'molds' => $moldPage['rows'],
            'mold_page' => $moldPage,
            'mold' => $mold,
            'mold_id' => $moldId,
            'page' => $page,
            'compatibility' => $compatibility,
            'process_summary' => $processSummary,
            'calculation' => $calculation,
            'material_context' => $materialContext,
            'production_requirement' => $productionRequirement,
            'production_assumptions' => $productionAssumptions,
            'duration_hours' => $durationHours,
            'target_good_parts' => $targetGoodParts,
            'query' => $query,
            'status_filter' => $status ?? 'all',
            'mutation_enabled' => self::mutationAvailable(),
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
            'read_error' => $readError,
        ]);
    }

    public static function createForm(View $view): void
    {
        $context = self::resolveContext($_GET['organization_id'] ?? null);
        $old = self::pullOld();
        $molds = $context instanceof OrganizationMembershipContext
            ? MoldRevisionReadService::listMoldOptions($context)
            : [];
        $selectedMoldId = self::positiveId($old['mold_id'] ?? ($_GET['mold_id'] ?? null));
        $selectedMold = $context instanceof OrganizationMembershipContext && $selectedMoldId !== null
            ? MoldRevisionReadService::findMold($selectedMoldId, $context)
            : null;
        $view->render('InjectionMolding::form.php', [
            'pageTitle' => t('module.injection_molding.create_title'),
            'context' => $context,
            'molds' => $molds,
            'row' => $old,
            'material_options' => MoldMaterialContextService::optionsForMold(
                $selectedMold ?? [],
                $context,
                trim((string)($old['effective_from'] ?? '')) ?: null
            ),
            'edit' => false,
            'mutation_enabled' => self::mutationAvailable(),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function editForm(View $view, mixed $revisionInput, mixed $moldInput): void
    {
        $context = self::resolveContext($_GET['organization_id'] ?? null);
        $revisionId = self::positiveId($revisionInput);
        $moldId = self::positiveId($moldInput);
        $row = $context instanceof OrganizationMembershipContext
            && $revisionId !== null
            && $moldId !== null
            ? MoldRevisionReadService::findByRevisionId($revisionId, $moldId, $context)
            : null;
        if (!$row) {
            self::flash('err', 'module.injection_molding.unavailable');
            header('Location: /apps/manufacturing/injection-molding/revisions');
            exit;
        }
        $view->render('InjectionMolding::form.php', [
            'pageTitle' => t('module.injection_molding.edit_title'),
            'context' => $context,
            'molds' => [$row],
            'row' => $row,
            'material_options' => MoldMaterialContextService::optionsForRevision(
                $row,
                $row,
                $context
            ),
            'edit' => true,
            'mutation_enabled' => self::mutationAvailable(),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function create(array $input): void
    {
        $redirect = '/apps/manufacturing/injection-molding/revisions';
        try {
            $context = self::requireContext($input['organization_id'] ?? null);
            $moldId = self::positiveId($input['mold_id'] ?? null);
            if ($moldId === null) {
                throw new MoldRevisionMutationException('module.injection_molding.invalid_mold');
            }
            $result = MoldRevisionMutationService::createDraft(
                $moldId,
                self::editablePayload($input),
                $context,
                Auth::user()
            );
            self::flash('ok', 'module.injection_molding.created');
            $redirect .= '?organization_id=' . $context->organizationId()
                . '&mold_id=' . $result['mold_id'];
        } catch (\Throwable $e) {
            self::flash('err', self::message($e));
            self::storeOld($input);
        }
        header('Location: ' . $redirect);
        exit;
    }

    public static function update(array $input): void
    {
        $revisionId = self::positiveId($input['revision_id'] ?? null) ?? 0;
        $moldId = self::positiveId($input['mold_id'] ?? null) ?? 0;
        $redirect = '/apps/manufacturing/injection-molding/revisions/edit?revision_id='
            . $revisionId . '&mold_id=' . $moldId;
        try {
            $context = self::requireContext($input['organization_id'] ?? null);
            $result = MoldRevisionMutationService::updateDraft(
                $revisionId,
                $moldId,
                self::editablePayload($input),
                $context,
                Auth::user()
            );
            self::flash('ok', $result['no_change']
                ? 'module.injection_molding.no_change'
                : 'module.injection_molding.updated');
            $redirect .= '&organization_id=' . $context->organizationId();
        } catch (\Throwable $e) {
            self::flash('err', self::message($e));
            self::storeOld($input);
        }
        header('Location: ' . $redirect);
        exit;
    }

    public static function release(array $input): void
    {
        $revisionId = self::positiveId($input['revision_id'] ?? null) ?? 0;
        $moldId = self::positiveId($input['mold_id'] ?? null) ?? 0;
        $redirect = '/apps/manufacturing/injection-molding/revisions?organization_id='
            . (int)($input['organization_id'] ?? 0) . '&mold_id=' . $moldId;
        try {
            $context = self::requireContext($input['organization_id'] ?? null);
            MoldRevisionMutationService::releaseDraft(
                $revisionId,
                $moldId,
                $context,
                Auth::user()
            );
            self::flash('ok', 'module.injection_molding.released');
        } catch (\Throwable $e) {
            self::flash('err', self::message($e));
        }
        header('Location: ' . $redirect);
        exit;
    }

    public static function archive(array $input): void
    {
        $revisionId = self::positiveId($input['revision_id'] ?? null) ?? 0;
        $moldId = self::positiveId($input['mold_id'] ?? null) ?? 0;
        $redirect = '/apps/manufacturing/injection-molding/revisions?organization_id='
            . (int)($input['organization_id'] ?? 0) . '&mold_id=' . $moldId;
        try {
            $context = self::requireContext($input['organization_id'] ?? null);
            MoldRevisionMutationService::archiveRevision(
                $revisionId,
                $moldId,
                $context,
                Auth::user()
            );
            self::flash('ok', 'module.injection_molding.archived');
        } catch (\Throwable $e) {
            self::flash('err', self::message($e));
        }
        header('Location: ' . $redirect);
        exit;
    }

    private static function resolveContext(mixed $selection): ?OrganizationMembershipContext
    {
        $resolved = ProductOrganizationScope::resolve($selection);
        return ($resolved['allowed'] ?? false) === true
            && ($resolved['context'] ?? null) instanceof OrganizationMembershipContext
            ? $resolved['context']
            : null;
    }

    private static function requireContext(mixed $selection): OrganizationMembershipContext
    {
        $context = self::resolveContext($selection);
        if (!$context) {
            throw new MoldRevisionMutationException('module.injection_molding.organization_required');
        }
        return $context;
    }

    private static function mutationAvailable(): bool
    {
        return MoldRevisionMutationService::isRuntimeMutationEnabled()
            && function_exists('can')
            && can('manufacturing.manage');
    }

    /** @return array<string,mixed> */
    private static function editablePayload(array $input): array
    {
        unset($input['csrf'], $input['organization_id'], $input['mold_id'], $input['revision_id']);
        return $input;
    }

    private static function positiveId(mixed $value): ?int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/', $value) !== 1) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : (int)$id;
    }

    private static function calculationDecimal(mixed $value): ?string
    {
        if ($value === null || $value === '' || !is_string($value)) {
            return null;
        }
        $value = trim($value);
        return preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,4})?$/', $value) === 1
            && (float)$value > 0
            ? $value
            : null;
    }

    /**
     * Strict percentage strictly greater than zero and at most one hundred.
     */
    private static function percentageInput(mixed $value): ?string
    {
        $decimal = self::calculationDecimal($value);
        return $decimal !== null && (float)$decimal <= 100 ? $decimal : null;
    }

    private static function nonNegativeDecimalInput(mixed $value): ?string
    {
        if ($value === null || $value === '' || !is_string($value)) {
            return null;
        }
        $value = trim($value);
        return preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,4})?$/', $value) === 1
            ? $value
            : null;
    }

    private static function positiveIntInput(mixed $value): ?string
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $raw = trim((string)$value);
        if ($raw === '' || preg_match('/^[1-9][0-9]*$/', $raw) !== 1) {
            return null;
        }
        $parsed = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $parsed === false ? null : (string)min((int)$parsed, 1000);
    }

    private static function nonNegativeInt(mixed $value): int
    {
        if (!is_string($value) && !is_int($value)) {
            return 0;
        }
        $raw = (string)$value;
        if ($raw === '' || preg_match('/^(0|[1-9][0-9]*)$/', $raw) !== 1) {
            return 0;
        }
        $parsed = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        return $parsed === false ? 0 : min((int)$parsed, 100000);
    }

    private static function queryText(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }
        return trim(substr($value, 0, 120));
    }

    private static function statusFilter(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $status = strtolower(trim($value));
        return in_array($status, ['draft', 'released', 'superseded', 'archived'], true)
            ? $status
            : null;
    }

    private static function flash(string $key, string $message): void
    {
        $_SESSION['ipm_revision_flash_' . $key] = $message;
    }

    private static function pullFlash(string $key): string
    {
        $name = 'ipm_revision_flash_' . $key;
        $value = (string)($_SESSION[$name] ?? '');
        unset($_SESSION[$name]);
        return $value;
    }

    /** @return array<string,mixed> */
    private static function pullOld(): array
    {
        $old = $_SESSION['ipm_revision_old'] ?? [];
        unset($_SESSION['ipm_revision_old']);
        return is_array($old) ? $old : [];
    }

    private static function storeOld(array $input): void
    {
        unset($input['csrf']);
        $_SESSION['ipm_revision_old'] = $input;
    }

    private static function message(\Throwable $e): string
    {
        $message = trim($e->getMessage());
        if ($message === '' || !str_starts_with($message, 'module.injection_molding.')) {
            return 'module.injection_molding.operation_failed';
        }
        return t($message);
    }
}
