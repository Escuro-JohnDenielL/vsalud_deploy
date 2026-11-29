<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CancellationRequest extends Model
{
    protected $table = 'cancellation_requests';

    protected $fillable = [
        'reserve_id',
        'patron_email',
        'reason',
        'status',
        'admin_id',
        'admin_note',
        'refund_eligible',
        'refund_amount',
        'event_date_at_request',
        'refund_cutoff_date',
        'refund_policy_version',
        'refund_policy_text',
        'refund_evaluated_at',
        'refund_override',
        'refund_decision',
        'refund_override_note',
    ];

    protected $casts = [
        'status' => 'string',
        'refund_eligible' => 'boolean',
        'refund_amount' => 'decimal:2',
        'event_date_at_request' => 'date',
        'refund_cutoff_date' => 'date',
        'refund_evaluated_at' => 'datetime',
        'refund_override' => 'boolean',
        'refund_decision' => 'boolean',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class, 'reserve_id', 'reserve_id');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id', 'admin_id');
    }
}
