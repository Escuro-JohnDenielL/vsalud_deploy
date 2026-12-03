<?php

namespace App\Support;

use App\Models\Inquiry;
use App\Models\Reservation;

/**
 * The single lifecycle stage of a reservation record, derived from the inquiry,
 * its reservation (at most one) and its approved payments.
 *
 * Nothing is stored: inquiry.status and reservation.status stay exactly as they
 * are, so no existing email, waitlist offer or occupancy check changes. The
 * stage is the merged view's read model, and it deliberately gives the
 * reservation precedence over the inquiry status, because the reservation is
 * what occupies the venue and what payments are measured against.
 *
 * Payment stages use Villa Salud's own booking vocabulary: "Pencil Booked" is a
 * reservation with a partial (down) payment recognised, and "Booked" is a
 * reservation whose approved payments cover the agreed total in full. The
 * stage keys stay stable so saved filters and exports keep working; only the
 * labels are the patron-facing wording.
 *
 * The same rules are expressed once in SQL (App\Services\ReservationRecordQuery)
 * for filtering. Keep the two in step; ReservationStageTest locks the matrix.
 */
class ReservationStage
{
    public const INQUIRY = 'inquiry';
    public const IN_PROGRESS = 'in_progress';
    public const CONFIRMED = 'confirmed';
    public const PARTIALLY_PAID = 'partially_paid';
    public const PAID = 'paid';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';
    public const REFUNDED = 'refunded';
    public const RESERVATION_REMOVED = 'reservation_removed';

    /** Stage => label, in the order the filter lists them. */
    public const LABELS = [
        self::INQUIRY => 'Inquiry',
        self::IN_PROGRESS => 'In Progress',
        self::CONFIRMED => 'Confirmed',
        self::PARTIALLY_PAID => 'Pencil Booked',
        self::PAID => 'Booked',
        self::COMPLETED => 'Completed',
        self::CANCELLED => 'Cancelled',
        self::REFUNDED => 'Refunded',
        self::RESERVATION_REMOVED => 'Reservation removed',
    ];

    /** Stage => x-ui.badge variant. */
    public const VARIANTS = [
        self::INQUIRY => 'warning',
        self::IN_PROGRESS => 'info',
        self::CONFIRMED => 'info',
        self::PARTIALLY_PAID => 'warning',
        self::PAID => 'success',
        self::COMPLETED => 'success',
        self::CANCELLED => 'danger',
        self::REFUNDED => 'neutral',
        self::RESERVATION_REMOVED => 'neutral',
    ];

    public static function label(string $stage): string
    {
        return self::LABELS[$stage] ?? $stage;
    }

    public static function variant(string $stage): string
    {
        return self::VARIANTS[$stage] ?? 'neutral';
    }

    /**
     * @param  string  $approvedPaid  approved payment total, as a bc-math string
     */
    public static function stageFor(Inquiry $inquiry, ?Reservation $reservation, string $approvedPaid, bool $hasRefund): string
    {
        if ($reservation === null) {
            return match ($inquiry->status) {
                'Completed' => self::RESERVATION_REMOVED,
                'Cancelled' => self::CANCELLED,
                'In Progress' => self::IN_PROGRESS,
                default => self::INQUIRY,
            };
        }

        if ($reservation->status === 'cancelled') {
            return $hasRefund ? self::REFUNDED : self::CANCELLED;
        }

        if ($reservation->status === 'completed') {
            return self::COMPLETED;
        }

        $paid = bcadd($approvedPaid, '0', 2);

        if (bccomp($paid, '0.00', 2) <= 0) {
            return self::CONFIRMED;
        }

        // No agreed total yet: money is in, but nothing to measure it against.
        if ($reservation->total_amount === null) {
            return self::PARTIALLY_PAID;
        }

        return bccomp($paid, bcadd((string) $reservation->total_amount, '0', 2), 2) >= 0
            ? self::PAID
            : self::PARTIALLY_PAID;
    }
}
