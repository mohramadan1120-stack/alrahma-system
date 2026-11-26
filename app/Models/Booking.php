<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\ServiceOption;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A customer's reservation of seats on a trip.
 *
 * Prices are a snapshot taken when the booking was created, so later
 * price changes on the trip never alter an existing booking.
 */
#[Fillable([
    'booking_number',
    'trip_id',
    'customer_id',
    'created_by',
    'seats',
    'transport_type',
    'room_type',
    'with_breakfast',
    'trip_price',
    'extras_price',
    'total_amount',
    'status',
    'confirmed_at',
    'cancelled_at',
    'notes',
])]
class Booking extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'transport_type' => ServiceOption::class,
            'room_type' => ServiceOption::class,
            'status' => BookingStatus::class,
            'with_breakfast' => 'boolean',
            'trip_price' => 'decimal:2',
            'extras_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    // ----- Relationships -----

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** The sales employee who created the booking. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function commission(): HasOne
    {
        return $this->hasOne(Commission::class);
    }

    public function evaluation(): HasOne
    {
        return $this->hasOne(Evaluation::class);
    }

    // ----- Money -----

    /** Sum of every payment recorded on this booking. */
    public function paidAmount(): float
    {
        return round((float) $this->payments()->sum('amount'), 2);
    }

    /** What the customer still owes on this booking (computed, never stored). */
    public function remainingAmount(): float
    {
        return round((float) $this->total_amount - $this->paidAmount(), 2);
    }

    // ----- Query scopes -----

    /**
     * Staff see every booking; a customer sees only their own.
     * Usage: Booking::visibleTo($user)
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasAnyPermission(['view bookings'])) {
            return;
        }

        $query->whereHas('customer', fn(Builder $q) => $q->where('user_id', $user->id));
    }

    /**
     * Matches the term against the booking number or the customer's name/phone/email.
     * Usage: Booking::search($term)
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $like = '%' . addcslashes($term, '%_\\') . '%';

        $query->where(function (Builder $q) use ($term, $like) {
            $q->where('booking_number', 'like', $like)
                ->orWhereHas('customer', fn(Builder $c) => $c->search($term));
        });
    }
}
