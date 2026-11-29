<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The refund rule, in one place.
 *
 * A payment is refundable only when the event is MORE than the configured
 * cutoff away (config payments.refund_cutoff_days, default 30):
 *
 *   event in 31 days  -> refundable (the full amount paid is returned)
 *   event in 30 days  -> non-refundable (cancellation is still allowed)
 *   event in 29 days  -> non-refundable
 *
 * Two moments ask the question, and they know different things:
 *
 *  - forPayment():   before a receipt is uploaded. The amount is not known yet,
 *                    so it only answers whether a payment made now WOULD be
 *                    refundable, and stores that wording with the payment.
 *  - evaluate():     when a cancellation is requested. The approved paid total
 *                    is known, so it also states how much would be returned,
 *                    and that determination is frozen on the request.
 *
 * Dates are compared as Asia/Manila calendar days, because that is the day the
 * guest and the office both mean by "the event date".
 */
class RefundPolicy
{
    public const REASON_OK = 'ok';
    public const REASON_NO_AMOUNT = 'no_amount';
    public const REASON_NO_DATE = 'no_date';
    public const REASON_EVENT_PASSED = 'event_passed';
    public const REASON_WITHIN_CUTOFF = 'within_cutoff';

    public static function cutoffDays(): int
    {
        return max(0, (int) config('payments.refund_cutoff_days', 30));
    }

    public static function version(): string
    {
        return (string) config('payments.refund_policy_version', 'refund-2026-12');
    }

    /**
     * The terms shown before a receipt is uploaded. No amount is claimed here:
     * the payment has not been approved, and a refund is calculated from the
     * approved total at cancellation time.
     *
     * @return array{event_date: string|null, cutoff_date: string|null, days_before_event: int|null, refundable: bool, refundable_amount: string, reason: string, policy_version: string, disclaimer: string}
     */
    public static function forPayment(mixed $eventDate, ?CarbonInterface $now = null): array
    {
        $core = self::core($eventDate, $now);

        $result = array_merge(self::blank(), [
            'event_date' => $core['event_date'],
            'cutoff_date' => $core['cutoff_date'],
            'days_before_event' => $core['days_before_event'],
            'refundable' => $core['refundable_by_date'],
            'reason' => $core['reason'],
        ]);

        $days = $core['days_before_event'];
        $cutoff = self::cutoffDays();

        $result['disclaimer'] = match ($core['reason']) {
            self::REASON_NO_DATE => 'This reservation has no event date on record, so a refund cannot be computed. Please contact the office.',
            self::REASON_EVENT_PASSED => 'The event date has passed, so a payment made now would not be refundable. ' . $core['window'],
            self::REASON_WITHIN_CUTOFF => sprintf(
                'Non-refundable: your event is %d day%s away, which is within the %d-day cutoff. A payment made now would not be refunded if you cancel, although you may still cancel. %s',
                (int) $days,
                $days === 1 ? '' : 's',
                $cutoff,
                $core['window']
            ),
            default => sprintf(
                'Refundable: your event is %d days away, which is more than the %d-day cutoff. If you cancel before the cutoff, the full amount paid is refunded. %s',
                (int) $days,
                $cutoff,
                $core['window']
            ),
        };

        return $result;
    }

    /**
     * The determination frozen when a cancellation is requested. Uses the
     * approved paid total, so it can state the amount that would be returned.
     *
     * @return array{event_date: string|null, cutoff_date: string|null, days_before_event: int|null, refundable: bool, refundable_amount: string, reason: string, policy_version: string, disclaimer: string}
     */
    public static function evaluate(mixed $eventDate, string $approvedPaid = '0.00', ?CarbonInterface $now = null): array
    {
        $core = self::core($eventDate, $now);
        $paid = bcadd($approvedPaid !== '' ? $approvedPaid : '0', '0', 2);

        $result = array_merge(self::blank(), [
            'event_date' => $core['event_date'],
            'cutoff_date' => $core['cutoff_date'],
            'days_before_event' => $core['days_before_event'],
            'reason' => $core['reason'],
        ]);

        $paidLabel = '₱' . number_format((float) $paid, 2);
        $days = $core['days_before_event'];
        $cutoff = self::cutoffDays();

        if ($core['reason'] === self::REASON_NO_DATE) {
            return array_merge($result, [
                'disclaimer' => 'This reservation has no event date on record, so a refund cannot be computed. Please contact the office.',
            ]);
        }

        if ($core['reason'] === self::REASON_EVENT_PASSED) {
            return array_merge($result, [
                'disclaimer' => 'The event date has passed, so this payment is no longer refundable. ' . $core['window'],
            ]);
        }

        // Nothing has been recorded as paid: there is no amount to return yet.
        if (bccomp($paid, '0.00', 2) <= 0) {
            return array_merge($result, [
                'reason' => self::REASON_NO_AMOUNT,
                'disclaimer' => 'No approved payment amount has been recorded yet, so there is nothing to refund at this point. Contact the office once the reservation total and your payments are recorded. ' . $core['window'],
            ]);
        }

        if (! $core['refundable_by_date']) {
            return array_merge($result, [
                'disclaimer' => sprintf(
                    'Non-refundable: your event is %d day%s away, which is within the %d-day cutoff. You may still cancel, but the %s you paid will not be refunded. %s',
                    (int) $days,
                    $days === 1 ? '' : 's',
                    $cutoff,
                    $paidLabel,
                    $core['window']
                ),
            ]);
        }

        return array_merge($result, [
            'refundable' => true,
            'refundable_amount' => $paid,
            'disclaimer' => sprintf(
                'Refundable: your event is %d days away, which is more than the %d-day cutoff. If you cancel now, the full amount you paid (%s) is refundable. %s',
                (int) $days,
                $cutoff,
                $paidLabel,
                $core['window']
            ),
        ]);
    }

    /** Human label for a determination row in the admin screens. */
    public static function label(?bool $refundable): string
    {
        if ($refundable === null) {
            return 'Not evaluated';
        }

        return $refundable ? 'Refundable' : 'Non-refundable';
    }

    /**
     * The date arithmetic both moments share.
     *
     * @return array{event_date: string|null, cutoff_date: string|null, days_before_event: int|null, refundable_by_date: bool, reason: string, window: string}
     */
    private static function core(mixed $eventDate, ?CarbonInterface $now): array
    {
        $cutoff = self::cutoffDays();
        $today = ($now ? Carbon::instance($now) : Carbon::now())
            ->copy()->timezone('Asia/Manila')->startOfDay();

        $missing = [
            'event_date' => null,
            'cutoff_date' => null,
            'days_before_event' => null,
            'refundable_by_date' => false,
            'reason' => self::REASON_NO_DATE,
            'window' => '',
        ];

        if ($eventDate === null || $eventDate === '') {
            return $missing;
        }

        $event = $eventDate instanceof CarbonInterface
            ? Carbon::instance($eventDate)->copy()->timezone('Asia/Manila')->startOfDay()
            : Carbon::parse((string) $eventDate, 'Asia/Manila')->startOfDay();

        $days = (int) $today->diffInDays($event, false);
        $cutoffDate = $event->copy()->subDays($cutoff);

        return [
            'event_date' => $event->format('Y-m-d'),
            'cutoff_date' => $cutoffDate->format('Y-m-d'),
            'days_before_event' => $days,
            'refundable_by_date' => $days > $cutoff,
            'reason' => $days < 0
                ? self::REASON_EVENT_PASSED
                : ($days > $cutoff ? self::REASON_OK : self::REASON_WITHIN_CUTOFF),
            'window' => sprintf(
                'Refund window: more than %d days before the event (%s). Payments are non-refundable from %s onward.',
                $cutoff,
                $event->format('M j, Y'),
                $cutoffDate->format('M j, Y')
            ),
        ];
    }

    private static function blank(): array
    {
        return [
            'event_date' => null,
            'cutoff_date' => null,
            'days_before_event' => null,
            'refundable' => false,
            'refundable_amount' => '0.00',
            'reason' => self::REASON_NO_DATE,
            'policy_version' => self::version(),
            'disclaimer' => '',
        ];
    }
}
