{{--
    Shared form used by both the open-trip and edit-trip pages.

    Expected variables:
      $trip             - a Trip model (empty for create, loaded for edit)
      $prices           - extra-service prices keyed by option, e.g. ['air' => '800.00']
      $destinations     - [id => name] of selectable destinations
      $departureCenters - [id => name] of selectable departure centers
      $types            - [value => label] of trip types
      $action           - URL the form is submitted to
      $submitLabel      - text of the submit button
--}}
<form method="POST" action="{{ $action }}" novalidate>
    @csrf

    {{-- Browsers only submit GET/POST, so Laravel fakes PUT through a hidden field --}}
    @if ($trip->exists)
        @method('PUT')
    @endif

    <div class="row">
        <div class="col-md-6">
            {{-- The empty first option forces the user to choose consciously --}}
            <x-form.select
                name="destination_id"
                label="Destination"
                :options="['' => 'Select a destination'] + $destinations->all()"
                :selected="$trip->destination_id"
            />
        </div>
        <div class="col-md-6">
            <x-form.select
                name="departure_center_id"
                label="Departure center"
                :options="['' => 'Select a center'] + $departureCenters->all()"
                :selected="$trip->departure_center_id"
            />
        </div>

        <div class="col-md-6">
            <x-form.select name="type" label="Trip type" :options="$types" :selected="$trip->type?->value" />
        </div>
        <div class="col-md-6">
            {{-- Browsers expect dates as Y-m-d; the end date is calculated by the system --}}
            <x-form.input
                name="start_date"
                label="Start date"
                type="date"
                :value="$trip->start_date?->toDateString()"
                :min="$trip->exists ? null : now()->toDateString()"
                hint="The end date is calculated from the destination's duration."
                required
            />
        </div>

        <div class="col-md-6">
            <x-form.input
                name="capacity"
                label="Capacity (seats)"
                type="number"
                min="1"
                :value="$trip->capacity"
                :hint="$trip->exists ? 'Booked seats: ' . $trip->bookedSeats() . ' (capacity cannot go below this).' : null"
                required
            />
        </div>
        <div class="col-md-6">
            <x-form.input
                name="base_price"
                label="Seat price"
                type="number"
                step="0.01"
                min="0"
                :value="$trip->base_price"
                required
            />
        </div>
    </div>

    <h2 class="h6 text-uppercase text-muted mt-3 mb-1">Extra services</h2>
    <p class="text-muted small">Prices added on top of the seat price. Use 0 when a service is included.</p>

    <div class="row">
        {{-- One price field per service, generated from the ServiceOption enum --}}
        @foreach (App\Enums\ServiceOption::cases() as $option)
            <div class="col-md-6">
                <x-form.input
                    :name="$option->field()"
                    :label="$option->label() . ' price'"
                    type="number"
                    step="0.01"
                    min="0"
                    :value="$prices[$option->value] ?? 0"
                    required
                />
            </div>
        @endforeach
    </div>

    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
        <a href="{{ route('trips.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>