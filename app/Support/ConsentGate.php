<?php

namespace App\Support;

use App\Models\ConsentRecord;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * The patron consent gate for forms that collect personal data.
 *
 * Two shapes are supported because the forms are shaped differently:
 *
 *  - Reservation: the DPA notice lives in the agreement modal, which posts to
 *    POST /agree before the form can be used. That request stores the consent
 *    instant, notice version and technical data in the session; the booking
 *    submission then turns it into a consent row.
 *  - Every other form: the checkbox is part of the form, so the consent fields
 *    arrive with the submission.
 *
 * Admins entering a booking on a patron's behalf are exempt: they are staff
 * acting for the data subject, and their action is already recorded in the
 * admin audit trail.
 */
class ConsentGate
{
    public const MESSAGE = 'Please read and agree to the Data Privacy Act notice before submitting.';

    /** Checkbox the patron ticks, for forms that carry their own consent field. */
    public const FIELD = 'data_privacy_consent';

    /** Hidden field carrying the notice version the page was rendered with. */
    public const VERSION_FIELD = 'data_privacy_notice_version';

    /** Session keys written by POST /agree. */
    public const SESSION_ACCEPTED = 'guest_agreed';
    public const SESSION_VERSION = 'guest_consent_version';
    public const SESSION_AT = 'guest_consent_at';
    public const SESSION_IP = 'guest_consent_ip';
    public const SESSION_AGENT = 'guest_consent_agent';

    /**
     * True when the submission must be refused.
     */
    public static function required(bool $isAdminSubmission, mixed $sessionFlag): bool
    {
        return ! $isAdminSubmission && $sessionFlag !== true;
    }

    /**
     * Reservation-form consent.
     *
     * The patron page collects it in the agreement modal (POST /agree), which
     * leaves the consent and its notice version in the session. A submission
     * that carries the checkbox itself is equally explicit and is accepted too,
     * so any client that renders the same field is gated by the same rule.
     */
    public static function reservationAccepted(Request $request): bool
    {
        $session = $request->session();

        $sessionConsent = ! self::required(false, $session->get(self::SESSION_ACCEPTED))
            && self::sameVersion($session->get(self::SESSION_VERSION));

        return $sessionConsent || self::formAccepted($request);
    }

    /**
     * Consent for forms that post the checkbox and version themselves.
     */
    public static function formAccepted(Request $request): bool
    {
        return $request->boolean(self::FIELD)
            && self::sameVersion($request->input(self::VERSION_FIELD));
    }

    /**
     * Write the evidence row. Never throws: the booking or payment has already
     * been stored at this point, and a failed consent insert must not turn a
     * successful submission into an error the patron would retry.
     */
    public static function record(Request $request, string $formKey, array $attributes = []): ?ConsentRecord
    {
        try {
            $consentedAt = $attributes['consented_at'] ?? null;

            if ($consentedAt instanceof CarbonInterface) {
                $consentedAt = Carbon::instance($consentedAt);
            } elseif (is_string($consentedAt) && $consentedAt !== '') {
                $consentedAt = Carbon::parse($consentedAt);
            } else {
                $consentedAt = Carbon::now();
            }

            return ConsentRecord::create([
                'form_key' => $formKey,
                'notice_version' => (string) ($attributes['notice_version'] ?? ConsentNotice::version()),
                'consented_at' => $consentedAt,
                'expires_at' => ConsentNotice::expiresAt($consentedAt),
                'patron_id' => $attributes['patron_id'] ?? null,
                'inquiry_id' => $attributes['inquiry_id'] ?? null,
                'payment_id' => $attributes['payment_id'] ?? null,
                'subject_email' => $attributes['subject_email'] ?? null,
                'ip_address' => $attributes['ip_address'] ?? $request->ip(),
                'user_agent' => $attributes['user_agent'] ?? substr((string) $request->userAgent(), 0, 500),
            ]);
        } catch (\Throwable $e) {
            Log::error('Could not write consent record: ' . $e->getMessage());

            return null;
        }
    }

    /** Forget the reservation-form consent once it has been written. */
    public static function forgetSessionConsent(Request $request): void
    {
        $request->session()->forget([
            self::SESSION_ACCEPTED,
            self::SESSION_VERSION,
            self::SESSION_AT,
            self::SESSION_IP,
            self::SESSION_AGENT,
        ]);
    }

    private static function sameVersion(mixed $version): bool
    {
        return is_string($version)
            && $version !== ''
            && hash_equals(ConsentNotice::version(), $version);
    }
}
