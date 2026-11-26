<?php

namespace App\Services;

use App\Enums\ServiceOption;
use App\Enums\TripStatus;
use App\Models\Destination;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Business logic for trips: opening, editing and closing.
 *
 * Receives data that has ALREADY been validated by TripRequest,
 * and decides everything the user is not allowed to choose
 * (code, end date, status, creator).
 */
class TripService
{
    /**
     * Open a new trip together with the prices of its extra services.
     */
    public function create(array $data, User $creator): Trip
    {
        // One transaction: either the trip AND its prices are saved, or nothing is
        return DB::transaction(function () use ($data, $creator) {
            $trip = Trip::create([
                'code' => $this->generateCode(),
                'destination_id' => $data['destination_id'],
                'departure_center_id' => $data['departure_center_id'],
                'created_by' => $creator->id,
                'type' => $data['type'],
                'start_date' => $data['start_date'],
                'end_date' => $this->calculateEndDate($data['destination_id'], $data['start_date']),
                'capacity' => $data['capacity'],
                'base_price' => $data['base_price'],
                'status' => TripStatus::Open,
            ]);

            $this->syncPrices($trip, $data);

            return $trip;
        });
    }

    /**
     * Update an existing trip. Code, status and creator never change here.
     */
    public function update(Trip $trip, array $data): Trip
    {
        return DB::transaction(function () use ($trip, $data) {
            $trip->update([
                'destination_id' => $data['destination_id'],
                'departure_center_id' => $data['departure_center_id'],
                'type' => $data['type'],
                'start_date' => $data['start_date'],
                // Recalculated because the destination or start date may have changed
                'end_date' => $this->calculateEndDate($data['destination_id'], $data['start_date']),
                'capacity' => $data['capacity'],
                'base_price' => $data['base_price'],
            ]);

            $this->syncPrices($trip, $data);

            return $trip;
        });
    }

    /**
     * Close a trip: no more bookings or edits afterwards.
     */
    public function close(Trip $trip): Trip
    {
        $trip->update(['status' => TripStatus::Closed]);

        return $trip;
    }

    /**
     * Build the next trip code of the current year, e.g. TR-2026-0007.
     */
    private function generateCode(): string
    {
        return app(DocumentNumber::class)->next(Trip::class, 'code', 'TR');
    }

    /**
     * End date = start date + the duration (in weeks) defined by the destination.
     */
    private function calculateEndDate(string $destinationId, string $startDate): Carbon
    {
        $weeks = Destination::findOrFail($destinationId)->duration_weeks;

        return Carbon::parse($startDate)->addWeeks($weeks);
    }

    /**
     * Create or update the five service prices of a trip.
     */
    private function syncPrices(Trip $trip, array $data): void
    {
        foreach (ServiceOption::cases() as $option) {
            $trip->servicePrices()->updateOrCreate(
                ['service_option' => $option->value],
                ['price' => $data[$option->field()]],
            );
        }
    }
}
