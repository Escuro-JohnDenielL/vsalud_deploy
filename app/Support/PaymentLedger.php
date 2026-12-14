<?php

namespace App\Support;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Support\Collection;

/**
 * Builds the payment log rows (reservation groups and standalone payments)
 * from the current database state.
 *
 * Both the payment log page and the payment status endpoint use this, so a
 * status change can return the same totals and confirmation label the page
 * would render on a fresh request.
 */
final class PaymentLedger
{
    /**
     * @param  Collection<int, Payment>|null  $payments
     * @return Collection<int, array<string, mixed>>
     */
    public static function entries(?Collection $payments = null): Collection
    {
        $payments ??= Payment::orderByDesc('payment_id')->get();
        $inquiryIds = $payments->pluck('inquiry_id')->filter()->unique();
        $reservationCodes = $payments->pluck('reservation_code')
            ->filter(fn ($code) => $code !== null && $code !== '')
            ->unique();

        $reservationsByInquiry = Reservation::with(['inquiry', 'patron'])
            ->whereIn('inquiry_id', $inquiryIds)
            ->orderByDesc('reserve_id')
            ->get()
            ->keyBy('inquiry_id');

        $reservationsByCode = Reservation::with(['inquiry', 'patron'])
            ->whereHas('inquiry', fn ($query) => $query->whereIn('tracking_code', $reservationCodes))
            ->orderByDesc('reserve_id')
            ->get()
            ->filter(fn (Reservation $reservation) => $reservation->inquiry?->tracking_code !== null)
            ->keyBy(fn (Reservation $reservation) => $reservation->inquiry->tracking_code);

        $approvedByInquiry = [];
        foreach ($payments as $payment) {
            if ($payment->inquiry_id && $payment->status === 'approved' && $payment->amount !== null) {
                $key = $payment->inquiry_id;
                $approvedByInquiry[$key] = bcadd(
                    $approvedByInquiry[$key] ?? '0.00',
                    (string) $payment->amount,
                    2
                );
            }
        }

        $entries = [];
        $groupIds = 0;

        foreach ($payments as $payment) {
            $code = $payment->reservation_code;
            $reservation = $code !== null && $code !== '' ? $reservationsByCode->get($code) : null;

            if ($reservation && $reservation->total_amount !== null) {
                $entryKey = 'reservation:' . $code;
                if (! isset($entries[$entryKey])) {
                    $entries[$entryKey] = [
                        'kind' => 'reservation',
                        'group_key' => $entryKey,
                        'dom_id' => 'payment-group-' . (++$groupIds),
                        'sort_id' => $payment->payment_id,
                        'reservation_code' => $code,
                        'reservation' => $reservation,
                        'payments' => collect(),
                    ];
                }
                $entries[$entryKey]['payments']->push($payment);
                continue;
            }

            $linkedReservation = $payment->inquiry_id
                ? $reservationsByInquiry->get($payment->inquiry_id)
                : null;
            $total = $linkedReservation?->total_amount;
            $paid = $total === null
                ? null
                : bcadd($approvedByInquiry[$payment->inquiry_id] ?? '0.00', '0', 2);

            $remaining = $paid === null
                ? null
                : bcsub((string) $total, $paid, 2);

            $entries['payment:' . $payment->payment_id] = [
                'kind' => 'standalone',
                'group_key' => 'payment:' . $payment->payment_id,
                'sort_id' => $payment->payment_id,
                'payment' => $payment,
                'name' => $payment->full_name ?: 'Unknown patron',
                'email' => $payment->email ?: '-',
                'reservation_code' => $payment->reservation_code ?: null,
                'total_display' => $total === null ? '-' : self::formatMoney((string) $total),
                'paid_display' => $paid === null ? '-' : self::formatMoney($paid),
                'remaining_display' => $remaining === null ? '-' : self::formatMoney($remaining),
                'confirmation_label' => $total === null || $paid === null
                    ? 'Not tracked'
                    : self::confirmationLabel((string) $total, $paid, $remaining),
                'pending_count' => $payment->status === 'pending' ? 1 : 0,
            ];
        }

        return collect($entries)
            ->sortByDesc('sort_id')
            ->values()
            ->map(function (array $entry) {
                if ($entry['kind'] === 'standalone') {
                    $payment = $entry['payment'];
                    $entry['amount_display'] = self::paymentAmountDisplay($payment);
                    return $entry;
                }

                $approvedPaid = '0.00';
                $pendingCount = 0;
                foreach ($entry['payments'] as $payment) {
                    if ($payment->status === 'approved' && $payment->amount !== null) {
                        $approvedPaid = bcadd($approvedPaid, (string) $payment->amount, 2);
                    }
                    if ($payment->status === 'pending') {
                        $pendingCount++;
                    }
                    $payment->amount_display = self::paymentAmountDisplay($payment);
                }

                $total = (string) $entry['reservation']->total_amount;
                $remaining = bcsub($total, $approvedPaid, 2);
                $entry['total_display'] = self::formatMoney($total);
                $entry['paid_display'] = self::formatMoney($approvedPaid);
                $entry['remaining_display'] = self::formatMoney($remaining);
                $entry['pending_count'] = $pendingCount;
                $entry['payment_count'] = $entry['payments']->count();
                $entry['name'] = $entry['reservation']->patron->name
                    ?? $entry['payments']->first()?->full_name
                    ?? '-';
                $entry['email'] = $entry['reservation']->patron->email
                    ?? $entry['payments']->first()?->email
                    ?? '-';
                $entry['confirmation_label'] = self::confirmationLabel($total, $approvedPaid, $remaining);

                return $entry;
            });
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    public static function summary(array $entry): array
    {
        return [
            'group_key' => $entry['group_key'],
            'paid_display' => $entry['paid_display'],
            'remaining_display' => $entry['remaining_display'],
            'confirmation_label' => $entry['confirmation_label'],
            'confirmation_variant' => self::confirmationVariant($entry['confirmation_label']),
            'pending_count' => $entry['pending_count'],
        ];
    }

    public static function confirmationVariant(string $label): string
    {
        return match ($label) {
            'Fully paid' => 'success',
            'Downpayment received' => 'info',
            default => 'neutral',
        };
    }

    public static function confirmationLabel(string $total, string $paid, string $remaining): string
    {
        if (bccomp($remaining, '0.00', 2) === 0) {
            return 'Fully paid';
        }

        if (bccomp($paid, '0.00', 2) === 0) {
            return 'No payment yet';
        }

        if (bccomp($paid, self::defaultDownpayment($total), 2) >= 0) {
            return 'Downpayment received';
        }

        return 'No payment yet';
    }

    public static function defaultDownpayment(string $total): string
    {
        return PaymentAmount::downpayment($total);
    }

    public static function paymentAmountDisplay(Payment $payment): string
    {
        return $payment->amount === null
            ? 'amount not recorded'
            : self::formatMoney((string) $payment->amount);
    }

    public static function formatMoney(string $amount): string
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole);

        return $whole . '.' . str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
