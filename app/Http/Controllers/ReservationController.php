<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Patron;
use App\Models\Inquiry;
use App\Models\Payment;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Venue;
use App\Rules\EmailAddress;
use Illuminate\Support\Facades\Mail;
use App\Mail\ReservationSubmitted;
use App\Services\AvailabilityService;
use App\Services\VenueOccupancyService;
use App\Services\WaitlistService;
use App\Support\BookingRules;
use App\Support\ConsentGate;
use App\Support\ConsentNotice;
use App\Support\PatronAudit;
use App\Support\ReservationStage;
use App\Support\SecurityLog;
use App\Support\VenueSlot;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    public function create(Request $request)
    {
        $venues = Venue::active()->with('rates')->ordered()->get();

        if ($request->is('admin/*')) {
            return view('admin.reserve', compact('venues'));
        }

        $agreementAccepted = ConsentGate::reservationAccepted($request);

        return view('patron.mreserve', compact('agreementAccepted', 'venues'));
    }

    public function fetch_vreserve(Request $request)
    {
        return view('patron.vreserve');
    }

    public function store(Request $request)
    {
        $isAdminSubmission = $request->is('admin/*');

        // Consent is checked before anything else, so a refused submission
        // writes no row and never reaches the form-data log below. The
        // exemption is the authenticated admin guard, never a request field.
        if (! auth('admin')->check() && ! ConsentGate::reservationAccepted($request)) {
            SecurityLog::consentMissing($request->route()?->getName() ?? 'patron.mreserve.submit');

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => ConsentGate::MESSAGE,
                ], 403);
            }

            return redirect()->route('patron.mreserve')
                ->with('consent_error', ConsentGate::MESSAGE);
        }

        error_log('[RESERVATION] Form submission received');

        // Load the published reservation form definition
        $form = Form::with('activeFields')->where('slug', 'reservation')->where('is_published', true)->first();

        if (!$form) {
            return redirect()->back()->with('error', 'The reservation form is currently unavailable.');
        }

        // Build dynamic validation rules from the form fields
        $rules = [];
        foreach ($form->activeFields as $field) {
            $fieldRules = [];

            if ($field->required) {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            // Add type-specific rules
            $fieldRules = array_merge($fieldRules, match ($field->field_type) {
                'email' => ['max:254', new EmailAddress()],
                'tel'   => ['string', 'max:20'],
                'textarea' => ['string'],
                'select', 'radio' => ['string'],
                'checkbox' => ['array'],
                'date'  => ['date'],
                'time'  => [],
                default => ['string', 'max:255'], // text
            });

            $rules[$field->name] = $fieldRules;

            // If field has "Others" option, the _other field is only required when value is "Others"
            if ($field->has_other_option) {
                $otherName = $field->name . '_other';
                $rules[$otherName] = 'nullable|string|max:255';
            }
        }

        $rules['venue_rate_id'] = 'nullable|integer|exists:venue_rates,id';
        $validated = $request->validate($rules);

        // Extract patron fields (always present in the form)
        $patron = Patron::firstOrCreate(
            ['email' => $validated['email'] ?? $request->input('email')],
            [
                'name'           => $validated['name'] ?? $request->input('name', ''),
                'contact_number' => $validated['contact_number'] ?? $request->input('contact_number', ''),
            ]
        );

        // Build form_data JSON — all validated field values
        $formData = [];
        $fixedFields = ['name', 'email', 'contact_number', 'date', 'time', 'venue', 'event_type', 'theme_motif', 'message'];
        $hardcodedData = [];

        foreach ($form->activeFields as $field) {
            $fieldName = $field->name;
            $fieldValue = $validated[$fieldName] ?? $request->input($fieldName);

            // Handle "Others" fields
            if ($field->has_other_option && $fieldValue === 'Others') {
                $otherValue = $validated[$fieldName . '_other'] ?? $request->input($fieldName . '_other');
                $formData[$fieldName] = 'Others';
                if ($otherValue) {
                    $formData[$fieldName . '_other'] = $otherValue;
                }
                // For backward compat, also store in the legacy other columns
                if (in_array($fieldName, ['venue', 'event_type', 'theme_motif'])) {
                    $hardcodedData[$fieldName] = 'Others';
                    $hardcodedData['other_' . $fieldName] = $otherValue;
                }
            } else {
                $formData[$fieldName] = $fieldValue;
                if (in_array($fieldName, $fixedFields)) {
                    $hardcodedData[$fieldName] = $fieldValue;
                }
            }
        }

        $priceEstimate = app(\App\Services\VenuePricingService::class)->estimate(
            $hardcodedData['venue'] ?? $validated['venue'] ?? null,
            $formData['period'] ?? null,
            $validated['venue_rate_id'] ?? null
        );
        if ($priceEstimate !== null) {
            $formData['venue_price_estimate'] = $priceEstimate;
        }

        // Non-locking booking gates. An active reservation or an open inquiry
        // holds the venue + date + period, so a duplicate request is refused
        // here. This is a courtesy check: the authoritative check runs again,
        // under a lock, when the inquiry is confirmed.
        $requestedVenue = $hardcodedData['venue'] ?? $validated['venue'] ?? null;
        $requestedDate = $hardcodedData['date'] ?? $validated['date'] ?? null;
        $requestedPeriod = VenueSlot::normalizePeriod($formData['period'] ?? null)
            ?? VenueSlot::periodFromTimeText($hardcodedData['time'] ?? $validated['time'] ?? null);

        if ($requestedDate) {
            // A closed date is refused for everyone, admins included.
            if (app(AvailabilityService::class)->isClosed((string) $requestedDate)) {
                return $this->rejectSubmission($request, $isAdminSubmission, BookingRules::CLOSED_MESSAGE);
            }

            // Past dates are refused for patron submissions only. Admins may
            // still record an event that already happened.
            if (! $isAdminSubmission && BookingRules::isPastDate((string) $requestedDate)) {
                return $this->rejectSubmission($request, $isAdminSubmission, BookingRules::PAST_DATE_MESSAGE);
            }

            // Non-locking courtesy check: a date already at the daily event cap
            // cannot accept another inquiry. The authoritative check runs again
            // under the day lock when the inquiry is converted.
            if (app(AvailabilityService::class)->isAtCapacity((string) $requestedDate)) {
                return $this->rejectSubmission($request, $isAdminSubmission, BookingRules::FULL_MESSAGE);
            }
        }

        if ($requestedDate && VenueSlot::isTrackable($requestedVenue) && $requestedPeriod !== null
            && app(VenueOccupancyService::class)->isOccupied((string) $requestedVenue, (string) $requestedDate, $requestedPeriod)) {
            return $this->rejectSubmission($request, $isAdminSubmission, VenueSlot::CONFLICT_MESSAGE);
        }

        try {
            $inquiry = Inquiry::create([
                'patron_id'         => $patron->patron_id,
                'event_type'        => $hardcodedData['event_type'] ?? $validated['event_type'] ?? null,
                'other_event_type'  => $hardcodedData['other_event_type'] ?? null,
                'theme_motif'       => $hardcodedData['theme_motif'] ?? $validated['theme_motif'] ?? null,
                'other_theme_motif' => $hardcodedData['other_theme_motif'] ?? null,
                'venue'             => $hardcodedData['venue'] ?? $validated['venue'] ?? null,
                'other_venue'       => $hardcodedData['other_venue'] ?? null,
                'date'              => $hardcodedData['date'] ?? $validated['date'] ?? null,
                'time'              => $hardcodedData['time'] ?? $validated['time'] ?? null,
                'message'           => $hardcodedData['message'] ?? $validated['message'] ?? null,
                'status'            => 'Pending',
                'form_data'         => $formData, // Store all dynamic field data as JSON
            ]);

            // If the patron was on the waitlist (notified status), mark as claimed
            $claimedWaitlistSlot = false;

            try {
                $inquiryDate = $hardcodedData['date'] ?? $formData['date'] ?? null;
                if ($inquiryDate) {
                    $claimedWaitlistSlot = app(WaitlistService::class)->markAsClaimed($patron->email, $inquiryDate);
                }
            } catch (\Exception $e) {
                Log::error('Failed to update waitlist claim: ' . $e->getMessage());
            }

            // Patron-initiated bookings get an audit entry of their own. Admin
            // bookings are already covered by the admin trail.
            if (! $isAdminSubmission) {
                PatronAudit::log(
                    'Patron Inquiry Submitted',
                    $request,
                    $inquiry->tracking_code,
                    'booking inquiry submitted',
                    $inquiry->inquiry_id,
                    null,
                    (string) config('villasalud.privacy_notice_version', ''),
                    false
                );

                // The consent evidence: the instant and notice version are the
                // ones captured when the patron agreed, not the moment this
                // request happened to arrive. When the consent came with the
                // form itself, those values live on the request instead.
                $session = $request->session();
                $noticeVersion = $session->get(ConsentGate::SESSION_VERSION)
                    ?: $request->input(ConsentGate::VERSION_FIELD);

                ConsentGate::record($request, ConsentNotice::FORM_RESERVATION, [
                    'notice_version' => $noticeVersion,
                    'consented_at' => $session->get(ConsentGate::SESSION_AT) ?: now(),
                    'ip_address' => $session->get(ConsentGate::SESSION_IP) ?: $request->ip(),
                    'user_agent' => $session->get(ConsentGate::SESSION_AGENT)
                        ?: substr((string) $request->userAgent(), 0, 500),
                    'patron_id' => $patron->patron_id,
                    'inquiry_id' => $inquiry->inquiry_id,
                    'subject_email' => $patron->email,
                ]);

                ConsentGate::forgetSessionConsent($request);

                if ($claimedWaitlistSlot) {
                    PatronAudit::log(
                        'Patron Waitlist Claimed',
                        $request,
                        $inquiry->tracking_code,
                        'waitlist offer claimed by submitting a booking',
                        $inquiry->inquiry_id
                    );
                }
            }

            // Send reservation confirmation email via Laravel mail system
            try {
                Mail::to($patron->email)->send(new ReservationSubmitted([
                    'name'         => $patron->name,
                    'tracking_code' => $inquiry->tracking_code,
                    'date'         => $hardcodedData['date'] ?? $formData['date'] ?? 'N/A',
                    'time'         => $hardcodedData['time'] ?? $formData['time'] ?? 'N/A',
                    'venue'        => $hardcodedData['venue'] ?? $formData['venue'] ?? 'N/A',
                    'event_type'   => $hardcodedData['event_type'] ?? $formData['event_type'] ?? 'N/A',
                    'theme_motif'  => $hardcodedData['theme_motif'] ?? $formData['theme_motif'] ?? 'N/A',
                    'message'      => $hardcodedData['message'] ?? $formData['message'] ?? '',
                ], null));

                Log::info('Reservation submitted email sent to ' . $patron->email);
            } catch (\Throwable $emailError) {
                error_log('[RESERVATION] FAILED: ' . $emailError->getMessage());
                Log::error('Failed to send reservation confirmation email: ' . $emailError->getMessage(), [
                    'patron_id' => $patron->patron_id,
                    'inquiry_id' => $inquiry->inquiry_id,
                    'email' => $patron->email,
                    'trace' => $emailError->getTraceAsString(),
                ]);
            }

            // Redirect admin to admin home, patrons back to the request page.
            if ($request->is('admin/*')) {
                return redirect()->route('admin.home', ['toast' => 'success', 'toast_msg' => 'Inquiry successfully created!']);
            }

            // The tracking code is required to track, pay or cancel, so the
            // patron sees it once on the next page. It is flashed for a single
            // view and never placed in the URL.
            $request->session()->flash('tracking_code', $inquiry->tracking_code);

            return redirect()->route('patron.mreserve');
        } catch (\Throwable $th) {
            Log::error('Failed to insert inquiry: ' . $th->getMessage());

            if ($request->is('admin/*')) {
                return redirect()->route('admin.home', ['toast' => 'error', 'toast_msg' => 'Failed to create inquiry. Please try again.']);
            }

            return redirect()->route('patron.home', ['toast' => 'error', 'toast_msg' => 'Failed to create inquiry. Please try again.']);
        }
    }

    /**
     * Rejects a booking request without writing a row.
     *
     * AJAX callers get HTTP 409 with the message. Form posts go back to the form
     * with an error toast, which is how this page already reports failures.
     */
    private function rejectSubmission(Request $request, bool $isAdminSubmission, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 409);
        }

        $route = $isAdminSubmission ? 'admin.reserve.create' : 'patron.mreserve';

        return redirect()->route($route, [
            'toast' => 'error',
            'toast_msg' => $message,
        ]);
    }

    public function sendReply(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'message' => 'required|string',
            'inquiry_id' => 'required|exists:inquiry,inquiry_id',
        ]);

        $inquiry = Inquiry::with('patron')->findOrFail($request->inquiry_id);
        Log::info($inquiry);

        $mailSent = true;

        try {
            Mail::to($validated['email'])->send(new ReservationSubmitted(null, [
                'name'      => $inquiry->patron->name,
                'message'   => $validated['message'],
            ]));
        } catch (\Exception $e) {
            Log::error('Failed to send reply email: ' . $e->getMessage());
            $mailSent = false;
        }

        return response()->json([
            'success'   => true,
            'mail_sent' => $mailSent,
            'message'   => $mailSent ? 'Reply sent successfully.' : 'Reply could not be emailed to the patron.',
        ]);
    }

    public function fetchReservation(Request $request)
    {
        if (! ConsentGate::formAccepted($request)) {
            SecurityLog::consentMissing('fetch.reservation');

            return response()->json([
                'success' => false,
                'message' => ConsentGate::MESSAGE,
            ], 403);
        }

        $rawCode = $request->input('reservation_code');
        $rawEmail = $request->input('email');

        // Only strings are accepted. Anything else (arrays, objects) falls
        // through to the same generic response instead of raising an error
        // that would reveal a difference between the two lookups.
        $code = is_string($rawCode) ? trim($rawCode) : '';
        $email = is_string($rawEmail) ? trim($rawEmail) : '';

        // One generic payload is returned for every failure (blank input,
        // unknown code, wrong email) so the endpoint cannot be used to probe
        // which tracking codes exist.
        $notFound = ['success' => false, 'message' => 'Reservation not found.'];

        if ($code === '' || $email === '') {
            return response()->json($notFound);
        }

        $inquiry = Inquiry::with('patron')->where('tracking_code', $code)->first();

        if (!$inquiry || !$inquiry->patron) {
            return response()->json($notFound);
        }

        // Same ownership check as Patron\PaymentController::store.
        if (strtolower(trim((string) $inquiry->patron->email)) !== strtolower($email)) {
            return response()->json($notFound);
        }

        Log::info($inquiry);

        // Latest payment wins. Null when there is no payment at all, which
        // makes the UI render no payment badge.
        $latestPayment = $inquiry->payments()->orderByDesc('payment_id')->first();

        // The same stage the admin panel shows, so the patron reads the same
        // words: Pencil Booked for a partial (down) payment, Booked once the
        // approved payments cover the agreed total.
        $approvedPaid = (string) Payment::where('inquiry_id', $inquiry->inquiry_id)
            ->where('status', 'approved')
            ->whereNotNull('amount')
            ->selectRaw('CAST(COALESCE(SUM(amount), 0) AS CHAR) AS approved_total')
            ->value('approved_total');
        $hasRefund = Payment::where('inquiry_id', $inquiry->inquiry_id)
            ->where('status', 'refunded')
            ->exists();
        $bookingStage = ReservationStage::stageFor(
            $inquiry,
            $inquiry->reservation,
            $approvedPaid === '' ? '0.00' : $approvedPaid,
            $hasRefund
        );

        $reservation = [
            'Name' => $inquiry->patron->name ?? 'N/A',
            'Email' => $inquiry->patron->email ?? '-',
            'Contact' => $inquiry->patron->contact_number ?? '-',
            'Date' => $inquiry->date ?? '-',
            'Time' => $inquiry->time ?? '-',
            'Venue' => $inquiry->venue === 'Others' ? $inquiry->other_venue : $inquiry->venue,
            'Event Type' => $inquiry->event_type === 'Others' ? $inquiry->other_event_type : $inquiry->event_type,
            'Theme & Motif' => $inquiry->theme_motif === 'Others' ? $inquiry->other_theme_motif : $inquiry->theme_motif,
            'Status' => $inquiry->status ?? 'Pending',
            'Booking Status' => ReservationStage::label($bookingStage),
            'Payment Status' => $latestPayment?->status,
        ];

        // Merge dynamic form data if available
        if ($inquiry->form_data) {
            $formData = is_string($inquiry->form_data) ? json_decode($inquiry->form_data, true) : $inquiry->form_data;
            foreach ($formData as $key => $value) {
                // Only add if not already covered by hardcoded fields, or to supplement
                if (!isset($reservation[$key])) {
                    $reservation[ucfirst(str_replace('_', ' ', $key))] = $value;
                }
            }
        }

        // The lookup proved ownership, so this is a real act on the patron's
        // own booking. Record the consent given for it; a failed lookup stays
        // out of the table.
        ConsentGate::record($request, ConsentNotice::FORM_BOOKING_LOOKUP, [
            'patron_id' => $inquiry->patron_id,
            'inquiry_id' => $inquiry->inquiry_id,
            'subject_email' => $email,
        ]);

        return response()->json([
            'success' => true,
            'reservation' => $reservation,
        ]);
    }

    /**
     * Record the patron's Data Privacy Act consent for the reservation form.
     *
     * The checkbox lives in the agreement modal, which posts here before the
     * form is usable. The evidence (instant, notice version, IP, user-agent) is
     * kept in the session and written as a consent row when the booking is
     * stored, so an abandoned form leaves no row behind.
     */
    public function acceptAgreement(Request $request)
    {
        $version = (string) $request->input('notice_version', '');

        if (! hash_equals(\App\Support\ConsentNotice::version(), $version)) {
            return response()->json([
                'success' => false,
                'message' => 'This page was loaded with an older privacy notice. Please reload the page and read the current one.',
            ], 422);
        }

        $request->session()->put([
            ConsentGate::SESSION_ACCEPTED => true,
            ConsentGate::SESSION_VERSION => $version,
            ConsentGate::SESSION_AT => now()->toIso8601String(),
            ConsentGate::SESSION_IP => $request->ip(),
            ConsentGate::SESSION_AGENT => substr((string) $request->userAgent(), 0, 500),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Agreement accepted.',
        ]);
    }

}
