<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdminPagePermission;
use App\Models\CancellationRequest;
use App\Models\ConsentRecord;
use App\Models\Inquiry;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\ReservationRecordQuery;
use App\Support\ConsentNotice;
use App\Support\Csv;
use App\Support\ReservationStage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The merged Reservations panel: every inquiry, with its reservation and
 * payments folded in, one derived stage per row and a per-record history.
 *
 * It replaces the separate Inquiries and Reservation Logs pages without moving
 * any data: both tables are read where they are, and the existing action
 * endpoints are reused as-is.
 */
class ReservationsController extends Controller
{
    public function __construct(private readonly ReservationRecordQuery $records)
    {
    }

    public function index(Request $request)
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'stage' => trim((string) $request->query('stage', '')),
            'from' => trim((string) $request->query('from', '')),
            'to' => trim((string) $request->query('to', '')),
        ];

        $records = $this->records->paginate($filters);
        $capabilities = $this->capabilities();

        return view('admin.reservations', compact('records', 'filters', 'capabilities'));
    }

    /**
     * Everything the history drawer needs for one record, in one request.
     */
    public function history(Inquiry $inquiry): JsonResponse
    {
        $inquiry->load(['patron', 'reservation']);

        $reservation = $inquiry->reservation;
        $payments = Payment::where('inquiry_id', $inquiry->inquiry_id)->orderBy('payment_id')->get();
        $cancellations = $reservation
            ? CancellationRequest::where('reserve_id', $reservation->reserve_id)->orderBy('id')->get()
            : collect();

        $approvedPaid = $payments
            ->where('status', 'approved')
            ->whereNotNull('amount')
            ->reduce(fn (string $carry, Payment $payment) => bcadd($carry, (string) $payment->amount, 2), '0.00');

        $hasRefund = $payments->contains(fn (Payment $payment) => $payment->status === 'refunded');
        $stage = ReservationStage::stageFor($inquiry, $reservation, $approvedPaid, $hasRefund);

        $remaining = null;
        if ($reservation && $reservation->total_amount !== null) {
            $remaining = bcsub(bcadd((string) $reservation->total_amount, '0', 2), $approvedPaid, 2);
        }

        return response()->json([
            'record' => [
                'inquiry_id' => $inquiry->inquiry_id,
                'reserve_id' => $reservation?->reserve_id,
                'tracking_code' => $inquiry->tracking_code,
                'stage' => $stage,
                'stage_label' => ReservationStage::label($stage),
                'stage_variant' => ReservationStage::variant($stage),
                'name' => $inquiry->patron->name ?? 'None',
                'email' => $inquiry->patron->email ?? 'None',
                'contact' => $inquiry->patron->contact_number ?? 'None',
                'date' => $inquiry->date ? vs_date($inquiry->date) : 'None',
                'time' => $inquiry->time ? vs_time($inquiry->time) : 'None',
                'venue' => $this->valueOrOther($inquiry->venue, $inquiry->other_venue),
                'event_type' => $this->valueOrOther($inquiry->event_type, $inquiry->other_event_type),
                'theme_motif' => $this->valueOrOther($inquiry->theme_motif, $inquiry->other_theme_motif),
                'message' => $inquiry->message ?: 'No message provided.',
                'inquiry_status' => $inquiry->status,
                'reservation_status' => $reservation?->status,
                'total_amount' => $reservation?->total_amount === null
                    ? null
                    : number_format((float) $reservation->total_amount, 2, '.', ''),
                'approved_paid' => $approvedPaid,
                'remaining' => $remaining,
            ],
            'events' => $this->timeline($inquiry, $reservation, $payments, $cancellations),
            'capabilities' => $this->capabilities(),
        ]);
    }

    /**
     * CSV of the merged list, using the same formula-safe writer as the other
     * exports and recorded in the audit trail.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'stage' => trim((string) $request->query('stage', '')),
            'from' => trim((string) $request->query('from', '')),
            'to' => trim((string) $request->query('to', '')),
        ];

        $admin = Auth::guard('admin')->user();
        $name = trim((string) ($admin->f_name ?? '') . ' ' . (string) ($admin->l_name ?? ''))
            ?: (string) ($admin->email ?? 'Admin');

        ActivityLog::create([
            'admin_id' => $admin?->getAuthIdentifier() ?? 0,
            'activity_type' => 'Reservations Exported',
            'category' => 'data',
            'route_name' => 'admin.reservations.export',
            'http_method' => 'GET',
            'subject' => 'Reservations CSV',
            'description' => "Admin {$name} exported the reservations panel as CSV.",
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        $filename = 'reservations-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($filters) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Tracking code', 'Name', 'Email', 'Event date', 'Venue', 'Event type',
                'Stage', 'Total', 'Approved paid', 'Reservation status', 'Inquiry status',
            ], ',', '"', '');

            $this->records->baseQuery($filters)
                ->limit(10000)
                ->cursor()
                ->each(function (Inquiry $inquiry) use ($out) {
                    $reservation = $inquiry->reservation;

                    fputcsv($out, [
                        Csv::neutralize($inquiry->tracking_code ?? ''),
                        Csv::neutralize($inquiry->patron->name ?? ''),
                        Csv::neutralize($inquiry->patron->email ?? ''),
                        Csv::neutralize($inquiry->date ? $inquiry->date->format('Y-m-d') : ''),
                        Csv::neutralize($inquiry->venue ?? ''),
                        Csv::neutralize($inquiry->event_type ?? ''),
                        Csv::neutralize(ReservationStage::label((string) $inquiry->stage)),
                        $reservation?->total_amount === null
                            ? ''
                            : number_format((float) $reservation->total_amount, 2, '.', ''),
                        number_format((float) $inquiry->approved_paid, 2, '.', ''),
                        Csv::neutralize($reservation->status ?? ''),
                        Csv::neutralize($inquiry->status ?? ''),
                    ], ',', '"', '');
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Chronological history assembled from the record itself. Nothing is stored
     * for this: the booking, its consent, each receipt, the cancellation and the
     * linked audit entries are already there, each with its own timestamp.
     *
     * Cancellation approvals/denials are skipped from the audit rows because the
     * cancellation request itself already carries that event and its note.
     */
    private function timeline(Inquiry $inquiry, ?Reservation $reservation, $payments, $cancellations): array
    {
        $events = [];

        if ($inquiry->created_by_type !== 'admin') {
            $events[] = $this->event(
                $inquiry->created_at,
                'Booking request submitted',
                'Status at submission: ' . $inquiry->status,
                'Patron',
                'inquiry'
            );
        }

        foreach (ConsentRecord::where('inquiry_id', $inquiry->inquiry_id)->orderBy('consent_id')->get() as $consent) {
            $events[] = $this->event(
                $consent->consented_at,
                'Data Privacy Act consent recorded',
                ConsentNotice::label($consent->form_key) . ' · notice version ' . $consent->notice_version,
                'Patron',
                'consent'
            );
        }

        if ($reservation) {
            $events[] = $this->event(
                $reservation->created_at,
                'Reservation confirmed',
                'Venue ' . ($reservation->venue ?? '—') . ' reserved for the event',
                'Admin',
                'reservation'
            );
        }

        foreach ($payments as $payment) {
            $events[] = $this->event(
                $payment->created_at,
                'Payment receipt uploaded',
                ucfirst((string) $payment->payment_type) . ' · ' . strtoupper((string) $payment->payment_method),
                'Patron',
                'payment'
            );

            if ($payment->status !== 'pending' && $payment->updated_at) {
                $events[] = $this->event(
                    $payment->updated_at,
                    'Payment ' . $payment->status,
                    $payment->amount !== null
                        ? 'Amount ₱' . number_format((float) $payment->amount, 2)
                        : 'No amount recorded yet',
                    'Admin',
                    'payment'
                );
            }
        }

        foreach ($cancellations as $cancellation) {
            $events[] = $this->event(
                $cancellation->created_at,
                'Cancellation requested',
                $cancellation->reason ?: 'No reason given',
                'Patron',
                'cancellation'
            );

            if ($cancellation->status !== 'pending') {
                $events[] = $this->event(
                    $cancellation->updated_at,
                    'Cancellation ' . $cancellation->status,
                    $cancellation->admin_note ?: 'No admin note',
                    'Admin',
                    'cancellation'
                );
            }
        }

        $logRows = ActivityLog::query()
            ->where(function ($query) use ($inquiry, $reservation) {
                $query->where('inquiry_id', $inquiry->inquiry_id);

                if ($reservation) {
                    $query->orWhere('reserve_id', $reservation->reserve_id);
                }
            })
            ->whereNotIn('activity_type', ['Cancellation Approved', 'Cancellation Denied'])
            ->orderBy('created_at')
            ->get();

        foreach ($logRows as $log) {
            $events[] = $this->event(
                $log->created_at,
                $log->event_label,
                (string) $log->description,
                $log->admin_id === 0 ? 'Patron' : $log->admin_name,
                'audit'
            );
        }

        usort($events, fn (array $a, array $b) => strcmp($a['sort'], $b['sort']));

        return array_map(function (array $event) {
            unset($event['sort']);

            return $event;
        }, $events);
    }

    private function event(mixed $at, string $title, string $detail, string $actor, string $kind): array
    {
        $timestamp = $at ? Carbon::parse($at) : Carbon::now();

        return [
            'at' => $timestamp->copy()->timezone('Asia/Manila')->format('M j, Y g:i A'),
            'sort' => $timestamp->format('Y-m-d H:i:s'),
            'title' => $title,
            'detail' => trim($detail),
            'actor' => $actor,
            'kind' => $kind,
        ];
    }

    private function valueOrOther(?string $value, ?string $other): string
    {
        if ($value === 'Others' && $other) {
            return $other;
        }

        return $value ?: 'None';
    }

    /**
     * What this admin may do inside the panel. The routes enforce the same
     * slugs; this only decides which controls are rendered.
     *
     *  - manage: reservation actions (total, status, delete, AI brief, export)
     *  - inquiry: inquiry actions (reply, AI draft, inquiry status)
     *
     * The inquiry status route is mapped to "inquiries" or "reservations", so an
     * admin who can manage reservations can also confirm one.
     *
     * @return array{manage: bool, inquiry: bool}
     */
    private function capabilities(): array
    {
        return [
            'manage' => $this->can('reservations'),
            'inquiry' => $this->can('inquiries') || $this->can('reservations'),
        ];
    }

    private function can(string $slug): bool
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin) {
            return false;
        }

        if ($admin->role === 'super_admin') {
            return true;
        }

        return AdminPagePermission::where('admin_id', $admin->admin_id)
            ->where('page_slug', $slug)
            ->exists();
    }
}
