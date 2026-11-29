<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'payments';
    protected $primaryKey = 'payment_id';

    protected $fillable = [
        'full_name',
        'payment_type',
        'payment_method',
        'tracking_code',
        'reservation_code',
        'inquiry_id',
        'receipt_path',
        'email',
        'status',
        'admin_note',
        'amount',
        'refund_policy_version',
        'refund_policy_text',
        'refundable_at_payment',
        'refundable_amount_at_payment',
        'event_date_at_payment',
        'refund_cutoff_date',
        'refund_acknowledged_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'refundable_at_payment' => 'boolean',
        'refundable_amount_at_payment' => 'decimal:2',
        'event_date_at_payment' => 'date',
        'refund_cutoff_date' => 'date',
        'refund_acknowledged_at' => 'datetime',
    ];

    public function inquiry()
    {
        return $this->belongsTo(\App\Models\Inquiry::class, 'inquiry_id', 'inquiry_id');
    }
}
