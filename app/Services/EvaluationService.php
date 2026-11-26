<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Evaluation;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for evaluations: generating the customer's link and recording the answer.
 */
class EvaluationService
{
    /**
     * Generate the evaluation link of a finished, confirmed booking (once only).
     */
    public function request(Booking $booking): Evaluation
    {
        if ($booking->status !== BookingStatus::Confirmed) {
            throw ValidationException::withMessages(['evaluation' => 'Only confirmed bookings can be evaluated.']);
        }

        if ($booking->trip->end_date->gt(today())) {
            throw ValidationException::withMessages(['evaluation' => 'The trip has not ended yet.']);
        }

        if ($booking->evaluation()->exists()) {
            throw ValidationException::withMessages(['evaluation' => 'An evaluation link was already created for this booking.']);
        }

        return $booking->evaluation()->create([
            // Cryptographically secure random string: cannot be guessed
            'token' => Str::random(64),
            'sent_at' => now(),
        ]);
    }

    /**
     * Record the customer's answer, exactly once.
     */
    public function submit(Evaluation $evaluation, array $data): void
    {
        // Compare-and-set: the row is updated only if nobody answered in the meantime
        $updated = Evaluation::whereKey($evaluation->id)
            ->whereNull('submitted_at')
            ->update([
                'rating' => (int) $data['rating'],
                'comment' => $data['comment'] ?? null,
                'submitted_at' => now(),
            ]);

        if (! $updated) {
            throw ValidationException::withMessages(['evaluation' => 'This evaluation was already submitted.']);
        }
    }
}
