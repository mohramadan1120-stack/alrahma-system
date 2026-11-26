<?php

namespace App\Models;

use App\Enums\ServiceOption;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A price offer saved for a customer. It reserves nothing:
 * seats are only reserved when the quote is converted into a booking.
 */
#[Fillable([
    'customer_id',
    'trip_id',
    'created_by',
    'seats',
    'transport_type',
    'room_type',
    'with_breakfast',
    'total_amount',
    'valid_until',
    'booking_id',
])]
class SavedQuote extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'transport_type' => ServiceOption::class,
            'room_type' => ServiceOption::class,
            'with_breakfast' => 'boolean',
            'total_amount' => 'decimal:2',
            'valid_until' => 'date',
        ];
    }

    // ----- Relationships -----

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The booking this quote was converted into (null until then). */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    // ----- State -----

    /** A quote is valid through its "valid until" day. */
    public function isExpired(): bool
    {
        return $this->valid_until->lt(today());
    }

    public function isConverted(): bool
    {
        return $this->booking_id !== null;
    }

    // ----- Query scopes -----

    /**
     * Matches the term against the customer's name, phone or email.
     * Usage: SavedQuote::search($term)
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $query->whereHas('customer', fn(Builder $c) => $c->search($term));
    }
}
