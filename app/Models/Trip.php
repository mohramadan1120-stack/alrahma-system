<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\TripStatus;
use App\Enums\TripType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


//  A trip opened by the sales manager and booked by sales employees.
// The price of every extra service (transport, room, breakfast)
//  lives in the related service_prices rows.
#[Fillable([
    'code',
    'destination_id',
    'departure_center_id',
    'created_by',
    'type',
    'start_date',
    'end_date',
    'capacity',
    'base_price',
    'status',
])]
class Trip extends Model
{
    use HasUuids;


    //  Attribute casting: database values become PHP objects on read.

    protected function casts(): array
    {
        return [
            'type' => TripType::class,
            'status' => TripStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'base_price' => 'decimal:2',
        ];
    }

    // ----- Relationships -----

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function departureCenter(): BelongsTo
    {
        return $this->belongsTo(DepartureCenter::class);
    }

    // The sales manager who opened the trip.
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function servicePrices(): HasMany
    {
        return $this->hasMany(ServicePrice::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    // ----- Seat availability -----
    //   Seats currently held by bookings.
    //   Pending bookings count too: they reserve the seat until paid or cancelled.

    public function bookedSeats(): int
    {
        return (int) $this->bookings()
            ->where('status', '!=', BookingStatus::Cancelled->value)
            ->sum('seats');
    }

    //  Seats still free for new bookings (never negative).
    public function availableSeats(): int
    {
        return max(0, $this->capacity - $this->bookedSeats());
    }
}
