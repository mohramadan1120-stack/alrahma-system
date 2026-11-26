<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One payment (receipt voucher) received against a booking.
 * Payments are never edited or deleted: they are financial history.
 */
#[Fillable([
    'receipt_number',
    'booking_id',
    'received_by',
    'amount',
    'method',
    'paid_at',
    'notes',
])]
class Payment extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    // ----- Relationships -----

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** The employee who received the money. */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    // ----- Query scopes -----

    /**
     * Staff see every payment; a customer sees only payments on their own bookings.
     * Usage: Payment::visibleTo($user)
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasAnyPermission(['view payments'])) {
            return;
        }

        $query->whereHas('booking.customer', fn(Builder $q) => $q->where('user_id', $user->id));
    }

    /**
     * Matches the term against the receipt number or the customer's name/phone/email.
     * Usage: Payment::search($term)
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $like = '%' . addcslashes($term, '%_\\') . '%';

        $query->where(function (Builder $q) use ($term, $like) {
            $q->where('receipt_number', 'like', $like)
                ->orWhereHas('booking.customer', fn(Builder $c) => $c->search($term));
        });
    }
}
