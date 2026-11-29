<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The Data Privacy Act notice shown next to every patron form that collects
 * personal data, and the key space written to `consent_records`.
 *
 * One version string (config villasalud.privacy_notice_version) covers every
 * form, so a patron consenting on the payment page agrees to the same notice as
 * a patron consenting on the reservation form. Bump the config value whenever
 * the wording on /privacy changes.
 *
 * The wording lives here, not in the Blade component, so the form notice, the
 * privacy page and the tests cannot drift apart.
 */
class ConsentNotice
{
    public const FORM_RESERVATION = 'reservation';
    public const FORM_PAYMENT = 'payment';
    public const FORM_CANCELLATION = 'cancellation';
    public const FORM_CANCELLATION_LOOKUP = 'cancellation-lookup';
    public const FORM_BOOKING_LOOKUP = 'booking-lookup';
    public const FORM_FEEDBACK = 'feedback';
    public const FORM_REVIEW = 'review';
    public const FORM_WAITLIST = 'waitlist';

    private const LABELS = [
        self::FORM_RESERVATION => 'Reservation request',
        self::FORM_PAYMENT => 'Payment receipt',
        self::FORM_CANCELLATION => 'Cancellation request',
        self::FORM_CANCELLATION_LOOKUP => 'Cancellation lookup',
        self::FORM_BOOKING_LOOKUP => 'Booking lookup',
        self::FORM_FEEDBACK => 'Feedback',
        self::FORM_REVIEW => 'Verified review',
        self::FORM_WAITLIST => 'Waitlist entry',
    ];

    private const PURPOSES = [
        self::FORM_RESERVATION => 'To review and process your booking request, check venue availability, prepare your quotation and contact you about the event.',
        self::FORM_PAYMENT => 'To match your payment to your reservation, verify the receipt and keep an accounting record.',
        self::FORM_CANCELLATION => 'To review your cancellation request, apply the refund policy and tell you the decision.',
        self::FORM_CANCELLATION_LOOKUP => 'To find the reservation you want to cancel and confirm that it belongs to you.',
        self::FORM_BOOKING_LOOKUP => 'To show you the details of your own reservation and confirm that it belongs to you.',
        self::FORM_FEEDBACK => 'To review your feedback and improve our service.',
        self::FORM_REVIEW => 'To verify that you completed a booking before publishing your review.',
        self::FORM_WAITLIST => 'To add you to the waitlist and email you if a slot opens for that date.',
    ];

    public static function version(): string
    {
        return (string) config('villasalud.privacy_notice_version', 'dpa-2026-12');
    }

    public static function effectiveDate(): string
    {
        $raw = trim((string) config('villasalud.privacy_notice_effective_date', ''));

        if ($raw === '') {
            return '';
        }

        try {
            return Carbon::parse($raw)->format('F j, Y');
        } catch (\Throwable $e) {
            return $raw;
        }
    }

    public static function retentionMonths(): int
    {
        return max(1, (int) config('villasalud.consent_retention_months', 60));
    }

    /** e.g. "60 months (5 years)" — used in the notice text and the privacy page. */
    public static function retentionLabel(): string
    {
        $months = self::retentionMonths();

        if ($months % 12 !== 0) {
            return $months . ' months';
        }

        $years = intdiv($months, 12);

        return $months . ' months (' . $years . ($years === 1 ? ' year)' : ' years)');
    }

    /** When a consent given at $from stops being retained. */
    public static function expiresAt(?CarbonInterface $from = null): CarbonInterface
    {
        $from = $from ? Carbon::instance($from) : Carbon::now();

        return $from->copy()->addMonthsNoOverflow(self::retentionMonths());
    }

    public static function label(string $formKey): string
    {
        return self::LABELS[$formKey] ?? $formKey;
    }

    public static function purpose(string $formKey): string
    {
        return self::PURPOSES[$formKey] ?? 'To process your request.';
    }

    /**
     * What the patron is told we collect. Kept in one place so the IP address
     * and user-agent captured with the consent are disclosed wherever the
     * notice is shown.
     */
    public static function dataCollected(): array
    {
        return [
            'Your name, email address and contact number.',
            'The event and reservation details you type into the form: date, time, venue, event type, theme, guest count and your message.',
            'Payment details: the amount and payment type you declare, the payment method, and the receipt image you upload.',
            'Technical data saved together with your consent: your IP address, your browser\'s user-agent string, and the date, time and notice version of your consent.',
        ];
    }

    public static function storage(): string
    {
        return 'Stored in Villa Salud\'s booking database on the servers that run this system. Receipt images are kept in the system\'s private file storage. Your data is not sold and is not used for advertising.';
    }

    public static function access(): string
    {
        return 'Authorized Villa Salud staff who handle bookings, payments and records, and the IT administrators who maintain the system. When staff use the built-in AI reply or event-brief helper, limited booking details are sent to Google Gemini to draft the text, and staff review it before use. Otherwise data is shared only when the law requires it.';
    }

    public static function retention(): string
    {
        return 'Consent records are kept for ' . self::retentionLabel()
            . '. Booking, payment and cancellation records are kept for as long as needed to service your booking and to meet accounting and legal obligations.';
    }

    /**
     * Every form key that may be written to consent_records, in display order.
     */
    public static function knownForms(): array
    {
        return array_keys(self::LABELS);
    }
}
