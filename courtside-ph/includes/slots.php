<?php

function check_period(array $court, string $date, int $start, int $end): ?string
{
    if (!valid_date($date)) {
        return 'Choose a valid date.';
    }
    if ($start >= $end) {
        return 'The end time must be after the start time.';
    }
    if ($start < $court['open_hour'] || $end > $court['close_hour']) {
        return 'The time is outside the venue opening hours.';
    }
    if (has_started($date, $start)) {
        return 'That time has already passed.';
    }
    if ($date > date('Y-m-d', strtotime('+90 days'))) {
        return 'You can only schedule up to 90 days ahead.';
    }
    return null;
}

// $column is booking_id, session_id or block_id. Call inside a transaction.
// Throws a PDOException with code 23000 if any hour is already taken.
function reserve_slots(int $courtId, string $date, int $start, int $end, string $column, int $id): void
{
    if (!in_array($column, ['booking_id', 'session_id', 'block_id'], true)) {
        throw new InvalidArgumentException('Unknown slot type');
    }
    for ($hour = $start; $hour < $end; $hour++) {
        query(
            "INSERT INTO court_slots (court_id, slot_date, slot_hour, $column) VALUES (?, ?, ?, ?)",
            [$courtId, $date, $hour, $id]
        );
    }
}

// Run $work in a transaction. Returns an error message, or null on success.
function transaction(callable $work): ?string
{
    db()->beginTransaction();
    try {
        $work();
        db()->commit();
        return null;
    } catch (RuntimeException $ex) {
        db()->rollBack();
        if ($ex instanceof PDOException) {
            if ($ex->getCode() === '23000') {
                return 'One or more of those hours is no longer available.';
            }
            error_log($ex->getMessage());
            return 'Something went wrong while saving. Please try again.';
        }
        return $ex->getMessage();
    }
}

function slots_taken(int $sessionId): int
{
    return (int) query(
        "SELECT COALESCE(SUM(slots_reserved), 0) FROM open_play_registrations
         WHERE session_id = ? AND status = 'joined'",
        [$sessionId]
    )->fetchColumn();
}

function cancel_booking(int $bookingId): void
{
    transaction(function () use ($bookingId) {
        query("UPDATE bookings SET status = 'cancelled' WHERE booking_id = ?", [$bookingId]);
        query('DELETE FROM court_slots WHERE booking_id = ?', [$bookingId]);
    });
}
