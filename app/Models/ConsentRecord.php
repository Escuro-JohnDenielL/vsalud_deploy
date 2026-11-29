<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One Data Privacy Act consent, written on a successful form submission.
 *
 * Rows are evidence, not a workflow: nothing updates them afterwards except the
 * retention sweep, and they are deliberately not cascaded from the bookings they
 * cover.
 */
class ConsentRecord extends Model
{
    protected $table = 'consent_records';

    protected $primaryKey = 'consent_id';

    protected $fillable = [
        'form_key',
        'notice_version',
        'consented_at',
        'expires_at',
        'patron_id',
        'inquiry_id',
        'payment_id',
        'subject_email',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'consented_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function patron()
    {
        return $this->belongsTo(Patron::class, 'patron_id', 'patron_id');
    }

    public function inquiry()
    {
        return $this->belongsTo(Inquiry::class, 'inquiry_id', 'inquiry_id');
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')->where('expires_at', '<=', now());
    }

    /** Delete every record whose retention period has ended. */
    public static function pruneExpired(): int
    {
        return static::query()->expired()->delete();
    }
}
