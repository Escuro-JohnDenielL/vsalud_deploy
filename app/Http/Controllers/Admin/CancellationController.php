<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CancellationRequest;
use App\Models\Reservation;
use App\Models\Inquiry;
use App\Models\Payment;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Mail\CancellationApproved;
use App\Mail\CancellationDenied;
use App\Support\AuditNote;
use App\Services\WaitlistService;
use Illuminate\Support\Facades\Log;

class CancellationController extends Controller
{
    /**
     * Show all cancellation requests.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $requests = CancellationRequest::with(['reservation.patron', 'reservation.inquiry', 'admin'])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';

                $query->where(function ($group) use ($like) {
                    $group->where('patron_email', 'like', $like)
                        ->orWhereHas('reservation.patron', function ($patron) use ($like) {
                            $patron->where('name', 'like', $like)
                                ->orWhere('email', 'like', $like);
                        })
                        ->orWhereHas('reservation.inquiry', function ($inquiry) use ($like) {
                            $inquiry->where('tracking_code', 'like', $like);
                        });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.cancellations', compact('requests', 'search'));
    }

    /**
     * Approve a cancellation request.
     */
    public function approve(Request $request, $id)
    {
        // A decision about somebody else's booking has to carry a reason: the
        // note is what the patron and the audit trail are told.
        $validated = $request->validate([
            'admin_note' => AuditNote::requiredRules(),
            // policy (default) keeps the frozen determination; refund and
            // no_refund override it and are recorded as such.
            'refund_decision' => 'sometimes|nullable|in:policy,refund,no_refund',
        ]);

        $cancelRequest = CancellationRequest::with('reservation.inquiry')->findOrFail($id);

        if ($cancelRequest->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'This request has already been processed.',
            ]);
        }

        // The frozen policy result is kept as it was; the admin's decision is
        // stored next to it, and an override is flagged with its reason.
        $choice = (string) ($validated['refund_decision'] ?? 'policy');
        $policyEligible = $cancelRequest->refund_eligible;
        $refundDecision = match ($choice) {
            'refund' => true,
            'no_refund' => false,
            default => $policyEligible,
        };
        $refundOverride = $policyEligible !== null
            && $refundDecision !== null
            && $refundDecision !== $policyEligible;

        $admin = Auth::guard('admin')->user();
        $reservation = $cancelRequest->reservation;
        $inquiry = $reservation ? Inquiry::find($reservation->inquiry_id) : null;

        // A cancelled booking can still have receipts waiting for review. Each
        // one needs an explicit decision: void it, or leave it for review. The
        // decision is required before anything is changed, so nothing is ever
        // voided silently.
        $pendingPayments = $inquiry
            ? Payment::where('inquiry_id', $inquiry->inquiry_id)
                ->where('status', 'pending')
                ->orderBy('payment_id')
                ->get()
            : collect();

        $paymentDecisions = $this->paymentDecisions($request->input('payment_decisions'));

        if ($pendingPayments->isNotEmpty()) {
            $invalid = $pendingPayments->first(
                fn (Payment $payment) => isset($paymentDecisions[$payment->payment_id])
                    && ! in_array($paymentDecisions[$payment->payment_id], ['void', 'review'], true)
            );

            if ($invalid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Each pending payment must be marked void or left for review.',
                ], 422);
            }

            $missing = $pendingPayments->reject(
                fn (Payment $payment) => isset($paymentDecisions[$payment->payment_id])
            );

            if ($missing->isNotEmpty()) {
                return response()->json([
                    'success' => false,
                    'needs_payment_decisions' => true,
                    'message' => 'Choose what happens to each pending payment before approving this cancellation.',
                    'pending_payments' => $pendingPayments->map(fn (Payment $payment) => [
                        'payment_id' => $payment->payment_id,
                        'tracking_code' => $payment->tracking_code,
                        'payment_type' => $payment->payment_type,
                        'payment_method' => $payment->payment_method,
                        'amount' => $payment->amount,
                        'created_at' => vs_datetime($payment->created_at),
                    ])->values(),
                ], 409);
            }
        }

        $mailSent = true;

        try {
            // Update cancellation request
            $cancelRequest->status = 'approved';
            $cancelRequest->admin_id = $admin->admin_id;
            $cancelRequest->admin_note = $request->admin_note;
            $cancelRequest->refund_decision = $refundDecision;
            $cancelRequest->refund_override = $refundOverride;
            $cancelRequest->refund_override_note = $refundOverride ? $request->admin_note : null;
            $cancelRequest->save();

            // Apply the pending-payment decisions and record each one. A
            // receipt left for review keeps its pending status on purpose.
            foreach ($pendingPayments as $payment) {
                $decision = $paymentDecisions[$payment->payment_id] ?? 'review';

                if ($decision === 'void') {
                    $payment->status = 'rejected';
                    $payment->admin_note = 'Voided when cancellation request #' . $cancelRequest->id
                        . ' was approved. ' . $validated['admin_note'];
                    $payment->save();
                }

                ActivityLog::create([
                    'admin_id'      => $admin->admin_id,
                    'activity_type' => $decision === 'void' ? 'Payment Voided' : 'Payment Left For Review',
                    'category'      => 'data',
                    'subject'       => 'Payment #' . $payment->payment_id,
                    'description'   => "Admin {$admin->f_name} {$admin->l_name} "
                        . ($decision === 'void' ? 'voided' : 'left for review')
                        . " pending payment #{$payment->payment_id} while approving cancellation request #{$cancelRequest->id}."
                        . AuditNote::describe($validated['admin_note']),
                    'reserve_id'    => $reservation ? $reservation->reserve_id : null,
                    'inquiry_id'    => $inquiry ? $inquiry->inquiry_id : null,
                ]);
            }

            // Update reservation status
            if ($reservation) {
                $reservation->status = 'cancelled';
                $reservation->save();
            }

            // Update inquiry status
            if ($inquiry) {
                $inquiry->status = 'Cancelled';
                $inquiry->save();
            }

            // Notify the next person on the waitlist (slot freed up). Expired
            // offers are retired first so the freed slot goes to a patron who
            // can still act on it, not to a lapsed one.
            if ($reservation && $reservation->date) {
                try {
                    $waitlistService = app(WaitlistService::class);
                    $waitlistService->sweepExpiredNotifications();
                    $waitlistResult = $waitlistService->notifyNextForDate($reservation->date);

                    if (($waitlistResult['mail_sent'] ?? true) === false) {
                        $mailSent = false;
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to process waitlist after cancellation: ' . $e->getMessage());
                    $mailSent = false;
                }
            }

            // Log activity
            ActivityLog::create([
                'admin_id'      => $admin->admin_id,
                'activity_type' => 'Cancellation Approved',
                'description'   => "Admin {$admin->f_name} {$admin->l_name} approved cancellation request #{$cancelRequest->id} for reservation #{$reservation->reserve_id}"
                    . ' Refund: ' . ($refundDecision === null
                        ? 'not evaluated'
                        : ($refundDecision
                            ? 'refundable ' . number_format((float) $cancelRequest->refund_amount, 2)
                            : 'non-refundable'))
                    . ($refundOverride ? ' (admin override of the policy determination)' : '')
                    . AuditNote::describe($validated['admin_note']),
                'reserve_id'    => $reservation ? $reservation->reserve_id : null,
                'inquiry_id'    => $inquiry ? $inquiry->inquiry_id : null,
            ]);

            // Send approval email
            $emailData = [
                'name'          => $cancelRequest->patron_email,
                'tracking_code' => $inquiry->tracking_code ?? 'N/A',
                'date'          => $reservation->date ?? 'N/A',
                'time'          => $reservation->time ?? 'N/A',
                'venue'         => $reservation->venue ?? 'N/A',
                'event_type'    => $reservation->event_type ?? 'N/A',
                'theme_motif'   => $reservation->theme_motif ?? 'N/A',
                'admin_note'    => $request->admin_note,
                'refund_eligible' => $refundDecision,
                'refund_amount' => $cancelRequest->refund_amount,
                'refund_policy_text' => $cancelRequest->refund_policy_text,
                'refund_override' => $refundOverride,
            ];

            // Try to get patron name for a more personal email
            if ($reservation && $reservation->patron) {
                $emailData['name'] = $reservation->patron->name;
            }

            try {
                Mail::to($cancelRequest->patron_email)->send(new CancellationApproved($emailData));
            } catch (\Exception $mailError) {
                Log::error('Failed to send cancellation approved email: ' . $mailError->getMessage());
                $mailSent = false;
            }

            return response()->json([
                'success' => true,
                'mail_sent' => $mailSent,
                'message' => 'Cancellation request approved. Reservation has been cancelled.',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to approve cancellation: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to approve cancellation. Please try again.',
            ]);
        }
    }

    /**
     * Normalise the per-payment decisions sent by the approval dialog.
     *
     * @return array<int, string> payment_id => void|review
     */
    private function paymentDecisions(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $decisions = [];

        foreach ($raw as $paymentId => $decision) {
            if (! is_numeric($paymentId) || ! is_string($decision)) {
                continue;
            }

            $decisions[(int) $paymentId] = $decision;
        }

        return $decisions;
    }

    /**
     * Deny a cancellation request.
     */
    public function deny(Request $request, $id)
    {
        // Same rule as approval: a refusal without a recorded reason is not
        // something the office can stand behind later.
        $validated = $request->validate([
            'admin_note' => AuditNote::requiredRules(),
        ]);

        $cancelRequest = CancellationRequest::with('reservation.inquiry')->findOrFail($id);

        if ($cancelRequest->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'This request has already been processed.',
            ]);
        }

        $admin = Auth::guard('admin')->user();
        $reservation = $cancelRequest->reservation;
        $inquiry = $reservation ? Inquiry::find($reservation->inquiry_id) : null;

        $mailSent = true;

        try {
            // Update cancellation request
            $cancelRequest->status = 'denied';
            $cancelRequest->admin_id = $admin->admin_id;
            $cancelRequest->admin_note = $request->admin_note;
            $cancelRequest->save();

            // Log activity
            ActivityLog::create([
                'admin_id'      => $admin->admin_id,
                'activity_type' => 'Cancellation Denied',
                'description'   => "Admin {$admin->f_name} {$admin->l_name} denied cancellation request #{$cancelRequest->id} for reservation #{$reservation->reserve_id}"
                    . AuditNote::describe($validated['admin_note']),
                'reserve_id'    => $reservation ? $reservation->reserve_id : null,
                'inquiry_id'    => $inquiry ? $inquiry->inquiry_id : null,
            ]);

            // Send denial email
            $emailData = [
                'name'          => $cancelRequest->patron_email,
                'tracking_code' => $inquiry->tracking_code ?? 'N/A',
                'date'          => $reservation->date ?? 'N/A',
                'time'          => $reservation->time ?? 'N/A',
                'venue'         => $reservation->venue ?? 'N/A',
                'event_type'    => $reservation->event_type ?? 'N/A',
                'theme_motif'   => $reservation->theme_motif ?? 'N/A',
                'admin_note'    => $request->admin_note,
            ];

            if ($reservation && $reservation->patron) {
                $emailData['name'] = $reservation->patron->name;
            }

            try {
                Mail::to($cancelRequest->patron_email)->send(new CancellationDenied($emailData));
            } catch (\Exception $mailError) {
                Log::error('Failed to send cancellation denied email: ' . $mailError->getMessage());
                $mailSent = false;
            }

            return response()->json([
                'success' => true,
                'mail_sent' => $mailSent,
                'message' => 'Cancellation request denied.',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to deny cancellation: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to deny cancellation. Please try again.',
            ]);
        }
    }
}
