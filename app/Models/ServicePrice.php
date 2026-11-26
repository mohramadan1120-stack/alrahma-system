<?php

namespace App\Models;

use App\Enums\ServiceOption;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

//  Price of one optional service for one trip.
//  The price is an addition on top of the trip's base price.

#[Fillable(['trip_id', 'service_option', 'price'])]
class ServicePrice extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'service_option' => ServiceOption::class,
            'price' => 'decimal:2',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
