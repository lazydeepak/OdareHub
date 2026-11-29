<?php
declare(strict_types=1);

namespace Plugins\InjectionMolding\Controllers;

use App\Core\Auth;
use App\Core\View;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\InjectionMolding\Services\MoldRevisionMutationException;
use Plugins\InjectionMolding\Services\MoldRevisionMutationService;
use Plugins\InjectionMolding\Services\MoldRevisionReadService;
use Plugins\Products\Services\ProductOrganizationScope;

require_once __DIR__ . '/../Services/MoldRevisionReadService.php';
require_once __DIR__ . '/../Services/MoldRevisionMutationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';

final class MoldRevisionController
{
    public static function index(View $view): void
    {
        $context = self::resolveContext($_GET['organization_id'] ?? null);
        $moldId = self::positiveId($_GET['mold_id'] ?? null);
        $molds = $context instanceof OrganizationMembershipContext
            ? MoldRevisionReadService::listMoldOptions($context)
            : [];
        $page = $context instanceof OrganizationMembershipContext && $moldId !== null
            ? MoldRevisionReadService::listForMold($moldId, $context)
            : ['rows' => [], 'has_more' => false, 'next_offset' => null];

        $view->render('InjectionMolding::index.php', [
            'pageTitle' => t('module.injection_molding.title'),
            'context' => $context,
            'molds' => $molds,
            'mold_id' => $moldId,
            'page' => $page,
            'mutation_enabled' => self::mutationAvailable(),
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function createForm(View $view): void
    {
        $context = self::resolveContext($_GET['organization_id'] ?? null);
        $molds = $context instanceof OrganizationMembershipContext
            ? MoldRevisionReadService::listMoldOptions($context)
            : [];
        $view->render('InjectionMolding::form.php', [
            'pageTitle' => t('module.injection_molding.create_title'),
            'context' => $context,
            'molds' => $molds,
            'row' => self::pullOld(),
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
