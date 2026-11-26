<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for payments: recording a receipt voucher and,
 * when the booking becomes fully paid, confirming it.
 */
class PaymentService
{
    public function __construct(
        private DocumentNumber $numbers,
        private BookingService $bookings,
    ) {}

    /**
     * Record a payment against a pending booking.
     */
    public function record(Booking $booking, array $data, User $receiver): Payment
    {
        return DB::transaction(function () use ($booking, $data, $receiver) {
            // Lock the booking row: two simultaneous payments cannot both pass the "remaining" check
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== BookingStatus::Pending) {
                throw ValidationException::withMessages([
                    'booking' => 'Payments can only be recorded for pending bookings.',
                ]);
            }

            $amount = round((float) $data['amount'], 2);
            $remaining = $booking->remainingAmount();

            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'The amount exceeds the remaining balance (' . number_format($remaining, 2) . ').',
                ]);
            }

            $payment = Payment::create([
                'receipt_number' => $this->numbers->next(Payment::class, 'receipt_number', 'RC'),
                'booking_id' => $booking->id,
                'received_by' => $receiver->id,
                'amount' => $amount,
                'method' => $data['method'],
                'paid_at' => $data['paid_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ]);

            // Fully paid: the booking is confirmed and the employee earns the commission
            if ($booking->remainingAmount() <= 0) {
                $this->bookings->confirm($booking);
            }

            return $payment;
        });
    }
}
