<?php
declare(strict_types=1);

namespace Apps\Hospitality\Controllers;

use App\Core\Auth;
use App\Core\AclPolicy;
use Apps\Hospitality\Services\FrontDeskService;
use Apps\Hospitality\Services\HousekeepingService;
use Apps\Hospitality\Services\ReservationsService;
use Throwable;


/**
 * Operator-layer action edge for jailed /u/{username}/hospitality mutations.
 *
 * Performs only: hospitality.manage check, CSRF validation, input forwarding to
 * the single domain services, and a jailed success/error redirect.
 * It implements no business workflow of its own.
 */
final class OperatorActions
{
    public static function reservationCreate(array $operatorRoute): void
    {
        $username = rawurlencode((string)($operatorRoute['username'] ?? ''));
        $redirectTo = '/u/' . $username . '/hospitality';
        unset($_SESSION['operator_hospitality_created_reservation_id']);

        try {
            if (!AclPolicy::can('hospitality.manage', Auth::user())) {
                throw new \RuntimeException('HOSPITALITY_FORBIDDEN_MANAGE');
            }

            Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

            $payload = $_POST;
            $payload['guest_id'] = self::normalizePositiveId($_POST['guest_id'] ?? null);
            $payload['room_id'] = self::normalizeOptionalPositiveId($_POST['room_id'] ?? null);
            $reservationId = ReservationsService::create($payload);
            if ($reservationId <= 0) {
                throw new \RuntimeException('HOSPITALITY_RES_ID_INVALID');
            }

            $_SESSION['operator_hospitality_created_reservation_id'] = $reservationId;
            $_SESSION['operator_hospitality_flash_ok'] = 'HOSPITALITY_RES_CREATED';
        } catch (Throwable $e) {
            unset($_SESSION['operator_hospitality_created_reservation_id']);
            $_SESSION['operator_hospitality_flash_err'] = $e->getMessage();
        }

        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    /**
     * First room assignment for a booked, unassigned reservation through
     * the shared Hospitality-owned operation. Continuation always
     * returns to the exact reservation (success and rejection alike).
     */
    public static function frontDeskAssignRoom(array $operatorRoute): void
    {
        $username = rawurlencode((string)($operatorRoute['username'] ?? ''));
        $reservationId = self::submittedReservationId();
        $redirectTo = self::continuationPath($username, $reservationId);

        try {
            if (!AclPolicy::can('hospitality.manage', Auth::user())) {
                throw new \RuntimeException('HOSPITALITY_FORBIDDEN_MANAGE');
            }

            Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

            $result = ReservationsService::assignRoomToBookedReservation(
                $reservationId > 0 ? $reservationId : self::normalizePositiveId($_POST['reservation_id'] ?? null),
                self::normalizePositiveId($_POST['room_id'] ?? null)
            );

            $_SESSION['operator_hospitality_flash_ok'] = ($result['outcome'] ?? '') === 'already_assigned_same_room'
                ? 'HOSPITALITY_RES_ROOM_ALREADY_ASSIGNED'
                : 'HOSPITALITY_RES_ROOM_ASSIGNED';
        } catch (Throwable $e) {
            $_SESSION['operator_hospitality_flash_err'] = $e->getMessage();
        }

        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    public static function housekeepingStatus(array $operatorRoute): void
    {
        $username = rawurlencode((string)($operatorRoute['username'] ?? ''));
        $redirectTo = '/u/' . $username . '/hospitality';

        try {
            if (!AclPolicy::can('hospitality.manage', Auth::user())) {
                throw new \RuntimeException('HOSPITALITY_FORBIDDEN_MANAGE');
            }

            Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

            HousekeepingService::updateStatus(self::normalizePositiveId($_POST['room_id'] ?? null), $_POST);

            $_SESSION['operator_hospitality_flash_ok'] = 'HOSPITALITY_HK_UPDATED';
        } catch (Throwable $e) {
            $_SESSION['operator_hospitality_flash_err'] = $e->getMessage();
        }

        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    public static function frontDeskAddCharge(array $operatorRoute): void
    {
        $username = rawurlencode((string)($operatorRoute['username'] ?? ''));
        $reservationId = self::submittedReservationId();
        $redirectTo = self::continuationPath($username, $reservationId);

        try {
            if (!AclPolicy::can('hospitality.manage', Auth::user())) {
                throw new \RuntimeException('HOSPITALITY_FORBIDDEN_MANAGE');
            }

            Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

            FrontDeskService::addChargeForReservation($reservationId > 0 ? $reservationId : self::normalizePositiveId($_POST['reservation_id'] ?? null), $_POST);

            $_SESSION['operator_hospitality_flash_ok'] = 'HOSPITALITY_FD_CHARGE_ADDED';
        } catch (Throwable $e) {
            $_SESSION['operator_hospitality_flash_err'] = $e->getMessage();
        }

        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    public static function frontDeskMarkNoShow(array $operatorRoute): void
    {
        $username = rawurlencode((string)($operatorRoute['username'] ?? ''));
        $reservationId = self::submittedReservationId();
        $redirectTo = self::continuationPath($username, $reservationId);
        try {
            if (!AclPolicy::can('hospitality.manage', Auth::user())) {
                throw new \RuntimeException('HOSPITALITY_FORBIDDEN_MANAGE');
            }
            Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);
            FrontDeskService::markReservationNoShow($reservationId > 0 ? $reservationId : self::normalizePositiveId($_POST['reservation_id'] ?? null));
            $_SESSION['operator_hospitality_flash_ok'] = 'HOSPITALITY_RES_NO_SHOW';
        } catch (Throwable $e) {
            $_SESSION['operator_hospitality_flash_err'] = $e->getMessage();
        }
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    public static function frontDeskVoidCharge(array $operatorRoute): void
    {
        $username = rawurlencode((string)($operatorRoute['username'] ?? ''));
        $redirectTo = '/u/' . $username . '/hospitality';

        try {
            if (!AclPolicy::can('hospitality.manage', Auth::user())) {
                throw new \RuntimeException('HOSPITALITY_FORBIDDEN_MANAGE');
            }
            Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

            $chargeId = self::normalizePositiveId($_POST['charge_id'] ?? null);
            // Continuation context derives from the authoritative
            // persisted charge→folio→reservation relationship, never
            // from a submitted reservation identity.
            $redirectTo = self::continuationPath($username, FrontDeskService::reservationIdForCharge($chargeId) ?? 0);
            FrontDeskService::voidCharge($chargeId);
            $_SESSION['operator_hospitality_flash_ok'] = 'HOSPITALITY_FD_CHARGE_VOIDED';
        } catch (Throwable $e) {
            $_SESSION['operator_hospitality_flash_err'] = $e->getMessage();
        }
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    public static function frontDeskCancelReservation(array $operatorRoute): void
    {
        $username = rawurlencode((string)($operatorRoute['username'] ?? ''));
        $reservationId = self::submittedReservationId();
        $redirectTo = self::continuationPath($username, $reservationId);

        try {
            if (!AclPolicy::can('hospitality.manage', Auth::user())) {
                throw new \RuntimeException('HOSPITALITY_FORBIDDEN_MANAGE');
            }

            Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

            FrontDeskService::cancelReservation($reservationId > 0 ? $reservationId : self::normalizePositiveId($_POST['reservation_id'] ?? null));

            $_SESSION['operator_hospitality_flash_ok'] = 'HOSPITALITY_RES_CANCELLED';
        } catch (Throwable $e) {
            $_SESSION['operator_hospitality_flash_err'] = $e->getMessage();
        }

        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    public static function frontDeskCheckOut(array $operatorRoute): void
    {
        $username = rawurlencode((string)($operatorRoute['username'] ?? ''));
        $reservationId = self::submittedReservationId();
        $redirectTo = self::continuationPath($username, $reservationId);

        try {
            if (!AclPolicy::can('hospitality.manage', Auth::user())) {
                throw new \RuntimeException('HOSPITALITY_FORBIDDEN_MANAGE');
            }

            Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

            FrontDeskService::checkout($reservationId > 0 ? $reservationId : self::normalizePositiveId($_POST['reservation_id'] ?? null));

            $_SESSION['operator_hospitality_flash_ok'] = 'HOSPITALITY_FD_CHECKED_OUT';
        } catch (Throwable $e) {
            $_SESSION['operator_hospitality_flash_err'] = $e->getMessage();
        }

        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    public static function frontDeskCheckIn(array $operatorRoute): void
    {
        $username = rawurlencode((string)($operatorRoute['username'] ?? ''));
        $reservationId = self::submittedReservationId();
        $redirectTo = self::continuationPath($username, $reservationId);

        try {
            if (!AclPolicy::can('hospitality.manage', Auth::user())) {
                throw new \RuntimeException('HOSPITALITY_FORBIDDEN_MANAGE');
            }

            Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

            FrontDeskService::checkIn($reservationId > 0 ? $reservationId : self::normalizePositiveId($_POST['reservation_id'] ?? null));

            $_SESSION['operator_hospitality_flash_ok'] = 'HOSPITALITY_FD_CHECKED_IN';
        } catch (Throwable $e) {
            $_SESSION['operator_hospitality_flash_err'] = $e->getMessage();
        }

        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    /**
     * Confined continuation target: same-user Hospitality focus with the
     * exact reservation reference the existing lookup consumes. Only a
     * server-validated positive identity is ever embedded.
     */
    private static function continuationPath(string $username, int $reservationId): string
    {
        $path = '/u/' . $username . '/hospitality';

        return $reservationId > 0 ? $path . '?reservation_ref=' . $reservationId : $path;
    }

    private static function submittedReservationId(): int
    {
        try {
            return self::normalizePositiveId($_POST['reservation_id'] ?? null);
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Preserve an exact positive record identity from an untrusted POST value.
     * PHP integer coercion can turn malformed or overflowing input into a
     * different valid identifier before the domain service validates it.
     *
     * @param mixed $value
     */
    private static function normalizePositiveId(mixed $value): int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }

        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
            throw new \InvalidArgumentException('HOSPITALITY_ID_INVALID');
        }

        $maximum = (string)PHP_INT_MAX;
        if (strlen($value) > strlen($maximum)
            || (strlen($value) === strlen($maximum) && strcmp($value, $maximum) > 0)) {
            throw new \InvalidArgumentException('HOSPITALITY_ID_INVALID');
        }

        return (int)$value;
    }

    /** @param mixed $value */
    private static function normalizeOptionalPositiveId(mixed $value): int
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return 0;
        }

        return self::normalizePositiveId($value);
    }
}
