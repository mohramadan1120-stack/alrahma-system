<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's rating of a finished trip.
 *
 * The record is created when staff generate the link; the customer fills it in
 * through a public page protected only by the long random token.
 */
#[Fillable(['booking_id', 'token', 'rating', 'comment', 'sent_at', 'submitted_at'])]
class Evaluation extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'sent_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** Has the customer already answered? */
    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    /** The public address the customer opens to rate the trip. */
    public function url(): string
    {
        return route('evaluations.public.show', $this->token);
    }
}
