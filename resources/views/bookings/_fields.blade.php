{{--
    Fields shared by the new-booking and new-quote forms.

    Expected variables:
      $defaults          - unsaved Booking holding the default values
      $selectedTrip      - trip id to pre-select (or null)
      $trips, $customers - [id => label] dropdown data
      $transports, $rooms - [value => label] dropdown data
--}}
<div class="row">
    <div class="col-md-6">
        <x-form.select name="trip_id" label="Trip" :options="['' => 'Select a trip'] + $trips->all()" :selected="$selectedTrip" />
    </div>
    <div class="col-md-6">
        <x-form.select name="customer_id" label="Customer" :options="['' => 'Select a customer'] + $customers->all()" />
    </div>

    <div class="col-md-4">
        <x-form.input name="seats" label="Seats" type="number" min="1" :value="$defaults->seats" required />
    </div>
    <div class="col-md-4">
        <x-form.select name="transport_type" label="Transport" :options="$transports" :selected="$defaults->transport_type?->value" />
    </div>
    <div class="col-md-4">
        <x-form.select name="room_type" label="Room" :options="$rooms" :selected="$defaults->room_type?->value" />
    </div>
</div>

<x-form.checkbox name="with_breakfast" label="Include breakfast" />
