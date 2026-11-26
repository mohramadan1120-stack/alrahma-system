<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A person who books trips.
 *
 * Customers walk into the office, so they may have no login account:
 * user_id is only filled when a login account was created for them.
 */
#[Fillable(['user_id', 'full_name', 'phone', 'email', 'address'])]
class Customer extends Model
{
    use HasUuids;

    // ----- Relationships -----

    // The login account of this customer (null when they have none).
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function savedQuotes(): HasMany
    {
        return $this->hasMany(SavedQuote::class);
    }

        // ----- Money -----

    /**
     * What the customer owes overall: confirmed/pending bookings minus every payment received.
     * A negative number means the customer has credit (e.g. paid, then cancelled).
     */
    public function balance(): float
    {
        $billed = $this->bookings()
            ->where('status', '!=', \App\Enums\BookingStatus::Cancelled->value)
            ->sum('total_amount');

        $paid = Payment::whereHas('booking', fn($query) => $query->where('customer_id', $this->id))
            ->sum('amount');

        return round((float) $billed - (float) $paid, 2);
    }

    // ----- Query scopes -----


    // Usage: Customer::search($term)
    // Matches the term against name, phone or email. Does nothing when the term is empty.

    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        // Escape % and _ so the user's text is searched literally, not as LIKE wildcards
        $like = '%' . addcslashes($term, '%_\\') . '%';

        // Grouped in a closure so the ORs cannot leak into other conditions of the query
        $query->where(function (Builder $q) use ($like) {
            $q->where('full_name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like);
        });
    }
}
