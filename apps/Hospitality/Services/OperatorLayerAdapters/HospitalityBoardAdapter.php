<?php
declare(strict_types=1);

namespace Apps\Hospitality\Services\OperatorLayerAdapters;

use Apps\Hospitality\Services\FrontDeskService;
use Apps\Hospitality\Services\HousekeepingService;
use Apps\Hospitality\Services\ReservationsService;
use Apps\Hospitality\Services\RoomsService;

final class HospitalityBoardAdapter
{
    /**
     * @return array{guests:array<int,array<string,mixed>>,rooms:array<int,array<string,mixed>>}|null
     */
    public static function reservationFormOptions(): ?array
    {
        try {
            $options = ReservationsService::formOptions();
            return [
                'guests' => array_values((array)($options['guests'] ?? [])),
                'rooms' => array_values((array)($options['rooms'] ?? [])),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Resolve the exact reservation identity retained by the create redirect.
     * The caller supplies only a server-side session value; no user query
     * selector is accepted on the operator surface.
     *
     * @return array<string,mixed>|null
     */
    public static function createdReservation(int $reservationId): ?array
    {
        if ($reservationId <= 0) {
            return null;
        }

        try {
            $reservation = ReservationsService::findById($reservationId);
            return is_array($reservation) ? $reservation : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Resolve a browser-supplied exact reservation reference through the
     * existing owner read. The caller must already have passed the operator
     * surface/permission boundary; this adapter adds no new authority.
     *
     * @return array{valid:bool,available:bool,reservation:?array<string,mixed>}
     */
    public static function lookupReservation(string $reference): array
    {
        if ($reference === ''
            || !preg_match('/^[1-9][0-9]*$/D', $reference)
            || strlen($reference) > strlen((string)PHP_INT_MAX)
            || (strlen($reference) === strlen((string)PHP_INT_MAX)
                && strcmp($reference, (string)PHP_INT_MAX) > 0)
        ) {
            return ['valid' => false, 'available' => true, 'reservation' => null];
        }

        try {
            $reservation = ReservationsService::findById((int)$reference);
            if (!is_array($reservation)) {
                return ['valid' => true, 'available' => true, 'reservation' => null, 'continuity' => null];
            }

            return [
                'valid' => true,
                'available' => true,
                // Minimized operator-facing projection: the unrestricted
                // findById payload (note, rate, internal guest identity)
                // never leaves this adapter.
                'reservation' => self::operatorReservationProjection($reservation),
                'continuity' => self::continuityForReservation($reservation),
            ];
        } catch (\Throwable) {
            return ['valid' => true, 'available' => false, 'reservation' => null];
        }
    }

    /**
     * Delegate bounded operator search after the view's existing authority
     * boundary has admitted the Hospitality focus surface.
     *
     * @param array<string,mixed> $filters
     * @return array{valid:bool,available:bool,rows:array<int,array<string,mixed>>,truncated:bool,limit:int,next_cursor:?string,filters:array<string,string>}
     */
    public static function searchReservations(array $filters, mixed $cursor = ''): array
    {
        if (!is_string($cursor)) {
            return ['valid' => false, 'available' => true, 'rows' => [], 'truncated' => false, 'limit' => 50, 'next_cursor' => null, 'filters' => []];
        }
        try {
            $result = ReservationsService::searchOperator($filters, 50, $cursor);
            return [
                'valid' => true,
                'available' => true,
                'rows' => array_values((array)($result['rows'] ?? [])),
                'truncated' => ($result['truncated'] ?? false) === true,
                'limit' => (int)($result['limit'] ?? 50),
                'next_cursor' => isset($result['next_cursor']) && is_string($result['next_cursor']) ? $result['next_cursor'] : null,
                'filters' => (array)($result['filters'] ?? []),
            ];
        } catch (\InvalidArgumentException) {
            return ['valid' => false, 'available' => true, 'rows' => [], 'truncated' => false, 'limit' => 50, 'next_cursor' => null, 'filters' => []];
        } catch (\Throwable) {
            return ['valid' => true, 'available' => false, 'rows' => [], 'truncated' => false, 'limit' => 50, 'next_cursor' => null, 'filters' => []];
        }
    }

    /**
     * Allowlisted operator-facing reservation fields for the lookup
     * card. Guest contact/identity fields, rate, and private notes from
     * the administrative findById payload are deliberately excluded.
     *
     * @param array<string,mixed> $reservation
     * @return array<string,mixed>
     */
    private static function operatorReservationProjection(array $reservation): array
    {
        return [
            'id' => (int)($reservation['id'] ?? 0),
            'guest_label' => (string)($reservation['guest_label'] ?? ''),
            'room_id' => (int)($reservation['room_id'] ?? 0),
            'room_label' => (string)($reservation['room_label'] ?? ''),
            'check_in_date' => (string)($reservation['check_in_date'] ?? ''),
            'check_out_date' => (string)($reservation['check_out_date'] ?? ''),
            'actual_check_in_at' => (string)($reservation['actual_check_in_at'] ?? ''),
            'actual_check_out_at' => (string)($reservation['actual_check_out_at'] ?? ''),
            'reservation_status' => strtolower(trim((string)($reservation['reservation_status'] ?? ''))),
            'adults' => (int)($reservation['adults'] ?? 0),
            'children' => (int)($reservation['children'] ?? 0),
        ];
    }

    /**
     * Continuity evidence for one already-admitted exact reservation
     * (OH-HOSP-OPERATIONAL-CONTINUITY-01): allowlisted reservation
     * fields, assigned-room and recorded housekeeping evidence, and
     * read-only local folio evidence. Never creates a folio, never
     * interprets a missing housekeeping record as clean, and never
     * derives a room-readiness authorization from stored timestamps.
     *
     * @param array<string,mixed> $reservation Row from ReservationsService::findById().
     * @return array<string,mixed>
     */
    public static function continuityForReservation(array $reservation): array
    {
        $reservationId = (int)($reservation['id'] ?? 0);
        $rawRoomId = $reservation['room_id'] ?? null;
        $roomId = (int)$rawRoomId;

        $roomState = $rawRoomId === null ? 'unassigned' : 'inconsistent';
        $room = null;
        $housekeeping = [
            'state' => 'absent',
            'hk_status' => null,
            'last_cleaned_at' => '',
            'updated_at' => '',
            'cleaning_predates_checkout' => false,
        ];
        if ($rawRoomId !== null && $roomId <= 0) {
            $housekeeping['state'] = 'unavailable';
        }
        if ($roomId > 0) {
            try {
                $roomRow = RoomsService::findById($roomId);
            } catch (\Throwable) {
                $roomRow = null;
                $roomState = 'unavailable';
                $housekeeping['state'] = 'unavailable';
            }
            if ($roomState !== 'unavailable') {
                if (!is_array($roomRow)) {
                    $roomState = 'inconsistent';
                    $housekeeping['state'] = 'unavailable';
                } else {
                    $roomState = 'assigned';
                    $room = [
                        'room_number' => (string)($roomRow['room_number'] ?? ''),
                        'room_type' => (string)($roomRow['room_type'] ?? ''),
                        'floor' => (string)($roomRow['floor'] ?? ''),
                        'room_status' => (string)($roomRow['room_status'] ?? ''),
                    ];
                    try {
                        $hkRow = HousekeepingService::forRoom($roomId);
                        if (is_array($hkRow)) {
                            $housekeeping = [
                                'state' => 'recorded',
                                'hk_status' => strtolower(trim((string)($hkRow['hk_status'] ?? ''))),
                                'last_cleaned_at' => (string)($hkRow['last_cleaned_at'] ?? ''),
                                'updated_at' => (string)($hkRow['updated_at'] ?? ''),
                                'cleaning_predates_checkout' => false,
                            ];
                            $checkedOutAt = (string)($reservation['actual_check_out_at'] ?? '');
                            $housekeeping['cleaning_predates_checkout'] = $checkedOutAt !== ''
                                && $housekeeping['last_cleaned_at'] !== ''
                                && $housekeeping['last_cleaned_at'] < $checkedOutAt;
                        }
                    } catch (\Throwable) {
                        $housekeeping['state'] = 'unavailable';
                    }
                }
            }
        }

        $folioState = 'none';
        $folio = null;
        $charges = [];
        $chargesTruncated = false;
        $postedTotal = null;
        try {
            $folioRow = FrontDeskService::folioForReservation($reservationId);
            if (is_array($folioRow)) {
                $folioState = 'available';
                $folio = [
                    'id' => (int)($folioRow['id'] ?? 0),
                    'folio_status' => (string)($folioRow['folio_status'] ?? ''),
                ];
                $chargeRows = FrontDeskService::listCharges((int)$folioRow['id'], 51);
                $chargesTruncated = count($chargeRows) > 50;
                foreach (array_slice($chargeRows, 0, 50) as $chargeRow) {
                    $charges[] = [
                        'id' => (int)($chargeRow['id'] ?? 0),
                        'charge_type' => (string)($chargeRow['charge_type'] ?? ''),
                        'description' => (string)($chargeRow['description'] ?? ''),
                        'qty' => (string)($chargeRow['qty'] ?? ''),
                        'unit_amount' => (string)($chargeRow['unit_amount'] ?? ''),
                        'charge_status' => strtolower(trim((string)($chargeRow['charge_status'] ?? ''))),
                        'posted_at' => (string)($chargeRow['posted_at'] ?? ''),
                    ];
                }
                $postedTotal = FrontDeskService::openTotal((int)$folioRow['id']);
            }
        } catch (\Throwable) {
            $folioState = 'unavailable';
        }

        $assignment = ['state' => 'not_applicable', 'candidates' => [], 'truncated' => false];
        if ((string)($reservation['reservation_status'] ?? '') === 'booked' && $rawRoomId === null) {
            try {
                $candidateData = ReservationsService::roomAssignmentCandidates($reservationId);
                $assignment = [
                    'state' => ($candidateData['eligible'] ?? false)
                        ? 'eligible'
                        : ((string)($candidateData['reason'] ?? '') === 'invalid_dates' ? 'inconsistent' : 'not_applicable'),
                    'candidates' => (array)($candidateData['candidates'] ?? []),
                    'truncated' => ($candidateData['truncated'] ?? false) === true,
                ];
            } catch (\Throwable) {
                $assignment = ['state' => 'unavailable', 'candidates' => [], 'truncated' => false];
            }
        } elseif ((string)($reservation['reservation_status'] ?? '') === 'booked' && $rawRoomId !== null && $roomId <= 0) {
            $assignment = ['state' => 'inconsistent', 'candidates' => [], 'truncated' => false];
        }

        return [
            'assignment' => $assignment,
            'reservation' => [
                'id' => $reservationId,
                'guest_label' => (string)($reservation['guest_label'] ?? ''),
                'check_in_date' => (string)($reservation['check_in_date'] ?? ''),
                'check_out_date' => (string)($reservation['check_out_date'] ?? ''),
                'actual_check_in_at' => (string)($reservation['actual_check_in_at'] ?? ''),
                'actual_check_out_at' => (string)($reservation['actual_check_out_at'] ?? ''),
                'reservation_status' => strtolower(trim((string)($reservation['reservation_status'] ?? ''))),
                'adults' => (int)($reservation['adults'] ?? 0),
                'children' => (int)($reservation['children'] ?? 0),
            ],
            'room_state' => $roomState,
            'room' => $room,
            'housekeeping' => $housekeeping,
            'folio_state' => $folioState,
            'folio' => $folio,
            'charges' => $charges,
            'charges_truncated' => $chargesTruncated,
            'posted_total' => $postedTotal,
        ];
    }

    /**
     * Read-only operator payload over existing Hospitality foundation services.
     *
     * @return array<string,mixed>|null
     */
    public static function summary(): ?array
    {
        $frontDesk = FrontDeskService::board();
        $housekeeping = HousekeepingService::board();
        if ($frontDesk === null || $housekeeping === null) {
            return null;
        }

        $arrivals = array_values((array)($frontDesk['arrivals'] ?? []));
        $inhouse = array_values((array)($frontDesk['inhouse'] ?? []));
        $rooms = array_values($housekeeping);
        $housekeepingHandoff = null;
        $housekeepingHandoffTruncated = false;
        try {
            $handoffData = HousekeepingService::handoffBoard();
            if (is_array($handoffData)) {
                $housekeepingHandoff = $handoffData['rows'] ?? null;
                $housekeepingHandoffTruncated = ($handoffData['truncated'] ?? false) === true;
            }
        } catch (\Throwable) {
            $housekeepingHandoff = null;
        }
        $displayedInhouse = array_slice($inhouse, 0, 12);

        // Bounded folio detail for the displayed stays only; the KPI
        // total comes from the complete aggregate query. Retrieval
        // failure is explicit evidence state, never an apparent zero.
        $folioSummaries = [];
        $folioEvidenceAvailable = true;
        $openFolioTotal = null;
        try {
            $folioSummaries = FrontDeskService::folioSummariesForReservations(
                array_map(static fn(array $stay): int => (int)($stay['id'] ?? 0), $displayedInhouse)
            );
            $openFolioTotal = FrontDeskService::openFolioTotalForCheckedIn();
        } catch (\Throwable) {
            $folioEvidenceAvailable = false;
            $folioSummaries = [];
            $openFolioTotal = null;
        }

        return [
            'kpis' => [
                'arrivals_today' => self::arrivalsToday($arrivals),
                'inhouse' => count($inhouse),
                'rooms_attention' => self::roomsNeedingAttention($rooms),
                'open_folio_total' => $openFolioTotal,
            ],
            'arrivals' => array_slice($arrivals, 0, 12),
            'inhouse' => $displayedInhouse,
            'housekeeping' => [
                'rooms' => array_slice($rooms, 0, 80),
                'counts' => self::housekeepingCounts($rooms),
            ],
            'folio_summaries' => $folioSummaries,
            'folio_evidence_available' => $folioEvidenceAvailable,
            'housekeeping_handoff' => $housekeepingHandoff,
            'housekeeping_handoff_truncated' => $housekeepingHandoffTruncated,
        ];
    }

    /**
     * @param array<int,array<string,mixed>> $arrivals
     */
    private static function arrivalsToday(array $arrivals): int
    {
        $today = date('Y-m-d');
        $count = 0;
        foreach ($arrivals as $row) {
            if ((string)($row['check_in_date'] ?? '') === $today) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * @param array<int,array<string,mixed>> $rooms
     */
    private static function roomsNeedingAttention(array $rooms): int
    {
        $attention = ['dirty' => true, 'maintenance' => true, 'out_of_service' => true];
        $count = 0;
        foreach ($rooms as $room) {
            $status = strtolower(trim((string)($room['hk_status'] ?? '')));
            if (isset($attention[$status])) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * @param array<int,array<string,mixed>> $rooms
     * @return array<string,int>
     */
    private static function housekeepingCounts(array $rooms): array
    {
        $counts = [
            'pending' => 0,
            'clean' => 0,
            'dirty' => 0,
            'inspected' => 0,
            'maintenance' => 0,
            'out_of_service' => 0,
        ];
        foreach ($rooms as $room) {
            $status = strtolower(trim((string)($room['hk_status'] ?? '')));
            if ($status === '') {
                $status = 'pending';
            }
            if (!array_key_exists($status, $counts)) {
                $status = 'pending';
            }
            $counts[$status]++;
        }
        return $counts;
    }
}
