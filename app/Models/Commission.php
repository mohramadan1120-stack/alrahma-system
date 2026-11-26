<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Commission earned by a sales employee for one confirmed booking.
 * Rates are stored with the record, so later rate changes never alter old commissions.
 */
#[Fillable([
    'booking_id',
    'employee_id',
    'trip_rate',
    'extras_rate',
    'trip_commission',
    'extras_commission',
    'total_commission',
])]
class Commission extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'trip_rate' => 'decimal:2',
            'extras_rate' => 'decimal:2',
            'trip_commission' => 'decimal:2',
            'extras_commission' => 'decimal:2',
            'total_commission' => 'decimal:2',
        ];
    }

    // ----- Relationships -----

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    // ----- Query scopes -----

    /**
     * Managers and admins see every commission; an employee sees only their own.
     * Usage: Commission::visibleTo($user)
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasAnyPermission(['view commissions'])) {
            return;
        }

        $query->where('employee_id', $user->id);
    }
}
