<?php

namespace App\Services;

use App\Models\Inquiry;
use App\Support\ReservationStage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * The merged reservation list: one row per inquiry, with its reservation (if
 * any) joined in, plus the derived stage and the approved payment total.
 *
 * The inquiry is the root record: every reservation belongs to exactly one
 * inquiry, so a LEFT JOIN from inquiry loses nothing. The stage filter runs in
 * SQL so pagination and counts stay correct; the CASE below must mirror
 * ReservationStage::stageFor().
 */
class ReservationRecordQuery
{
    /** Approved money per inquiry, as a correlated subquery. */
    private const PAID_SQL = "(SELECT COALESCE(SUM(pm.amount), 0) FROM payments pm"
        . " WHERE pm.inquiry_id = inquiry.inquiry_id AND pm.status = 'approved' AND pm.amount IS NOT NULL)";

    private const STAGE_SQL = "CASE"
        . " WHEN reservation.reserve_id IS NULL AND inquiry.status = 'Completed' THEN 'reservation_removed'"
        . " WHEN reservation.reserve_id IS NULL AND inquiry.status = 'Cancelled' THEN 'cancelled'"
        . " WHEN reservation.reserve_id IS NULL AND inquiry.status = 'In Progress' THEN 'in_progress'"
        . " WHEN reservation.reserve_id IS NULL THEN 'inquiry'"
        . " WHEN reservation.status = 'cancelled' AND EXISTS (SELECT 1 FROM payments pr"
        . "   WHERE pr.inquiry_id = inquiry.inquiry_id AND pr.status = 'refunded') THEN 'refunded'"
        . " WHEN reservation.status = 'cancelled' THEN 'cancelled'"
        . " WHEN reservation.status = 'completed' THEN 'completed'"
        . " WHEN " . self::PAID_SQL . " <= 0 THEN 'confirmed'"
        . " WHEN reservation.total_amount IS NULL THEN 'partially_paid'"
        . " WHEN " . self::PAID_SQL . " >= reservation.total_amount THEN 'paid'"
        . " ELSE 'partially_paid' END";

    private const SEARCH_COLUMNS = ['inquiry.tracking_code', 'inquiry.venue', 'inquiry.event_type'];

    /**
     * @param  array{search?: string|null, stage?: string|null, from?: string|null, to?: string|null}  $filters
     */
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->baseQuery($filters)->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array{search?: string|null, stage?: string|null, from?: string|null, to?: string|null}  $filters
     */
    public function baseQuery(array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $stage = (string) ($filters['stage'] ?? '');
        $from = trim((string) ($filters['from'] ?? ''));
        $to = trim((string) ($filters['to'] ?? ''));

        $query = Inquiry::query()
            ->leftJoin('reservation', 'reservation.inquiry_id', '=', 'inquiry.inquiry_id')
            ->select(['inquiry.*'])
            ->selectRaw('(' . self::STAGE_SQL . ') as stage')
            ->selectRaw('(' . self::PAID_SQL . ') as approved_paid')
            ->with(['patron', 'reservation'])
            ->orderByDesc('inquiry.created_at')
            ->orderByDesc('inquiry.inquiry_id');

        if ($search !== '') {
            $like = '%' . $search . '%';

            $query->where(function (Builder $group) use ($like) {
                foreach (self::SEARCH_COLUMNS as $column) {
                    $group->orWhere($column, 'like', $like);
                }

                $group->orWhereHas('patron', function ($patron) use ($like) {
                    $patron->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('contact_number', 'like', $like);
                });
            });
        }

        if (isset(ReservationStage::LABELS[$stage])) {
            $query->whereRaw('(' . self::STAGE_SQL . ') = ?', [$stage]);
        }

        if ($from !== '') {
            $query->whereDate('inquiry.date', '>=', $from);
        }

        if ($to !== '') {
            $query->whereDate('inquiry.date', '<=', $to);
        }

        return $query;
    }
}
