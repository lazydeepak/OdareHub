<?php
declare(strict_types=1);

namespace Apps\Hospitality\Controllers;

use App\Core\Auth;
use Apps\Hospitality\Services\FrontDeskService;
use Apps\Hospitality\Services\ReservationsService;
use Throwable;

/**
 * Responsibility: Hospitality reservation entry: creates, transitions and room-assigns reservations.
 * Layer: Apps\Hospitality\Controllers
 * Dependencies: App\Core\Auth, Apps\Hospitality\Services\FrontDeskService, Apps\Hospitality\Services\ReservationsService, Throwable
 * Key Side Effects: Emits HTTP responses and reads request input. Renders views.
 */

final class ReservationsController
{
    public static function index($view): void
    {
        HospitalityAccess::requireView($view);

        $rows = null;
        $options = ['guests' => [], 'rooms' => []];
        try {
            $rows = ReservationsService::listReservations();
            $options = ReservationsService::formOptions();
        } catch (Throwable) {
            $rows = null; // schema not installed yet: honest read-only state
        }

        $view->render('hospitality::reservations.php', [
            'pageTitle' => t('hospitality.nav.reservations'),
            'rowCount' => is_array($rows) ? count($rows) : null,
            'rows' => $rows,
            'guestOptions' => $options['guests'],
            'roomOptions' => $options['rooms'],
            'ok' => self::flashKey('ok'),
            'err' => self::flashKey('err'),
        ]);
    }

    public static function create($view): void
    {
        HospitalityAccess::requireManage($view);
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        try {
            ReservationsService::create($_POST);
            HospitalityFlash::redirectOk('/apps/hospitality/reservations', 'HOSPITALITY_RES_CREATED');
        } catch (Throwable $e) {
            HospitalityFlash::redirectErr('/apps/hospitality/reservations', $e->getMessage());
        }
    }

    public static function transition($view): void
    {
        HospitalityAccess::requireManage($view);
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        try {
            $reservationId = self::strictPositiveId($_POST['id'] ?? null);
            $toStatus = strtolower(trim((string)($_POST['to_status'] ?? '')));
            if ($toStatus === 'checked_out') {
                // Checkout is owned by FrontDeskService (canonical
                // transition + folio closure in one transaction); the
                // direct lifecycle transition would leave the folio open.
                FrontDeskService::checkout($reservationId);
            } else {
                ReservationsService::transition($reservationId, (string)($_POST['to_status'] ?? ''));
            }
            HospitalityFlash::redirectOk('/apps/hospitality/reservations', 'HOSPITALITY_RES_TRANSITION_DONE');
        } catch (Throwable $e) {
            HospitalityFlash::redirectErr('/apps/hospitality/reservations', $e->getMessage());
        }
    }

    /**
     * Strict positive identity (same established approach as the
     * confined operator actions): malformed, fractional, or overflowing
     * input fails closed instead of coercing into another record.
     */
    /**
     * First room assignment (OH-HOSP-RESERVATION-PREPARATION-01) through
     * the shared Hospitality-owned operation.
     */
    public static function assignRoom($view): void
    {
        HospitalityAccess::requireManage($view);
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        try {
            $reservationId = self::strictPositiveId($_POST['id'] ?? null);
            $roomId = self::strictPositiveId($_POST['room_id'] ?? null);
            $result = ReservationsService::assignRoomToBookedReservation($reservationId, $roomId);
            HospitalityFlash::redirectOk(
                '/apps/hospitality/reservations',
                ($result['outcome'] ?? '') === 'already_assigned_same_room'
                    ? 'HOSPITALITY_RES_ROOM_ALREADY_ASSIGNED'
                    : 'HOSPITALITY_RES_ROOM_ASSIGNED'
            );
        } catch (Throwable $e) {
            HospitalityFlash::redirectErr('/apps/hospitality/reservations', $e->getMessage());
        }
    }

    private static function strictPositiveId(mixed $value): int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
            throw new \RuntimeException('HOSPITALITY_ID_INVALID');
        }
        $maximum = (string)PHP_INT_MAX;
        if (strlen($value) > strlen($maximum)
            || (strlen($value) === strlen($maximum) && strcmp($value, $maximum) > 0)) {
            throw new \RuntimeException('HOSPITALITY_ID_INVALID');
        }

        return (int)$value;
    }

    private static function flashKey(string $param): string
    {
        $raw = trim((string)($_GET[$param] ?? ''));
        return preg_match('/^[a-z0-9_.]+$/', strtolower($raw)) === 1 ? strtolower($raw) : '';
    }
}
