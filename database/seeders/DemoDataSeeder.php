<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\DepartureCenter;
use App\Models\Destination;
use App\Models\Evaluation;
use App\Models\Payment;
use App\Models\SavedQuote;
use App\Models\Trip;
use App\Models\User;
use App\Services\BookingService;
use App\Services\CustomerService;
use App\Services\EvaluationService;
use App\Services\PaymentService;
use App\Services\QuoteService;
use App\Services\TripService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Fills the system with realistic demo data so every page has something to show:
 * staff, departure centers, customers, trips, bookings, payments, commissions,
 * saved quotes and evaluations.
 *
 * It goes through the real services (TripService, BookingService, PaymentService...),
 * so every rule of the system is applied exactly as in normal use.
 *
 * Two independent phases, each skipped when its own marker already exists:
 *   1. main demo data  (marker: the first demo customer)
 *   2. extra demo data (marker: the first extra customer) - completes the gaps:
 *      bookings for the base customer account, inactive records, an empty trip, a second full trip...
 * Each phase runs inside ONE transaction: if anything fails, nothing of that phase is kept,
 * so the command can simply be run again.
 *
 * Run:  php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    private const MARKER_PHONE = '+97455501001';
    private const EXTRAS_MARKER_PHONE = '+97455503001';

    /** @var array<string, Trip> */
    private array $trips = [];

    /** @var array<string, int> days from today to each trip's start date (negative = finished) */
    private array $offsets = [];

    /** @var array<int, Customer> */
    private array $customers = [];

    /** @var array<int, User> */
    private array $employees = [];

    private int $paymentCounter = 0;

    public function run(): void
    {
        // Roles, destinations, settings and the four base accounts (all idempotent)
        $this->call(DatabaseSeeder::class);

        // Fills only fields that are still empty, so it is safe to repeat
        $this->completeBaseProfiles();

        if (Customer::where('phone', self::MARKER_PHONE)->exists()) {
            $this->command?->warn('Main demo data already exists - skipped.');
        } else {
            DB::transaction(fn() => $this->seedMainDemo());
        }

        if (Customer::where('phone', self::EXTRAS_MARKER_PHONE)->exists()) {
            $this->command?->warn('Extra demo data already exists - skipped.');
        } else {
            DB::transaction(fn() => $this->seedExtras());
        }

        $this->fillCustomerEmails();

        $this->command?->info(sprintf(
            'Demo data ready: %d users, %d customers, %d trips, %d bookings, %d payments, %d commissions, %d quotes, %d evaluations.',
            User::count(),
            Customer::count(),
            Trip::count(),
            Booking::count(),
            Payment::count(),
            Commission::count(),
            SavedQuote::count(),
            Evaluation::count(),
        ));
        $this->command?->info('Logins (password: "password"): admin@ / manager@ / employee@ / customer@alrahma.test');
    }

    // ------------------------------------------------------------------
    // Phase 1: main demo data
    // ------------------------------------------------------------------

    private function seedMainDemo(): void
    {
        $manager = User::where('email', 'manager@alrahma.test')->firstOrFail();

        $this->employees = $this->staffTeam();

        $centers = $this->createCenters();
        $this->customers = $this->createCustomers();
        $this->createTrips($manager, $centers, $this->mainTripSpecs());

        // 1) Bookings of trips that "already happened" (made while their dates were still in the future)
        $this->runBookings($this->pastBookings());

        // 2) Move those trips into the past and close them, then collect evaluations
        $this->movePastTrips(['T1', 'T2', 'T3', 'T4']);
        $this->createEvaluations(['T1', 'T2', 'T3', 'T4']);

        // 3) Bookings of upcoming trips, then saved quotes
        $this->runBookings($this->upcomingBookings());
        $this->createQuotes();

        $this->command?->info('Main demo data created.');
    }

    // ------------------------------------------------------------------
    // Phase 2: extra demo data (completes the gaps)
    // ------------------------------------------------------------------

    private function seedExtras(): void
    {
        $manager = User::where('email', 'manager@alrahma.test')->firstOrFail();

        $this->employees = $this->staffTeam();
        $this->createExtraStaff();

        $centers = $this->createCenters();
        $this->createInactiveCatalog();
        $this->customers = $this->createExtraCustomers();
        $this->createTrips($manager, $centers, $this->extraTripSpecs());

        // Finished trips: bookings first (their dates are still in the future), then move them back
        $this->runBookings($this->extraPastBookings());
        $this->movePastTrips(['X4', 'X5']);
        $this->createEvaluations(['X4', 'X5']);

        $this->runBookings($this->extraUpcomingBookings());

        // Quotes need an OPEN trip, so they go on X1 and X3 (X2 is full by now)
        $this->quote('X1', 99, 0, 2, 'land', 'double', true);
        $this->quote('X3', 100, 1, 3, 'land', 'single', false);

        $this->command?->info('Extra demo data created.');
    }

    // ------------------------------------------------------------------
    // Profiles and catalog
    // ------------------------------------------------------------------

    /**
     * Completes what the base seeders leave empty. Only touches empty fields.
     */
    private function completeBaseProfiles(): void
    {
        foreach (
            [
                'admin@alrahma.test' => '+97455500001',
                'manager@alrahma.test' => '+97455500002',
                'employee@alrahma.test' => '+97455500003',
                'customer@alrahma.test' => '+97455555555',
            ] as $email => $phone
        ) {
            User::where('email', $email)->whereNull('phone')->update(['phone' => $phone]);
        }

        $descriptions = [
            'Bursa' => 'The green city: the Grand Mosque, the Ottoman old town and the slopes of Uludag.',
            'Princes Islands' => 'Car-free islands in the Marmara Sea reached by ferry, with seaside walks and horse carriages.',
            'Yalova' => 'Thermal springs and quiet forest walks on the Marmara coast.',
            'Fethiye & Marmaris' => 'Turquoise bays, boat tours and long beaches on the Aegean-Mediterranean coast.',
            'Cappadocia' => 'Fairy chimneys, cave hotels and sunrise balloon flights.',
            'Sapanca & Masukiye' => 'Lake Sapanca and the green hills of Masukiye, ideal for a calm family escape.',
        ];

        foreach ($descriptions as $name => $text) {
            Destination::where('name', $name)->whereNull('description')->update(['description' => $text]);
        }

        $this->testCustomer();
    }

    /**
     * The customer record of the base account customer@alrahma.test (created if missing).
     */
    private function testCustomer(): Customer
    {
        $user = User::where('email', 'customer@alrahma.test')->firstOrFail();

        $customer = Customer::firstOrCreate(
            ['user_id' => $user->id],
            ['full_name' => $user->name, 'phone' => '+97455555555'],
        );

        $customer->update([
            'email' => $customer->email ?? $user->email,
            'address' => $customer->address ?? 'Doha, Qatar',
        ]);

        return $customer;
    }

    /**
     * Walk-in customers have no email: give them a plausible one (example.com is reserved for demos).
     */
    private function fillCustomerEmails(): void
    {
        Customer::whereNull('email')->whereNull('user_id')->get()->each(
            fn(Customer $customer) => $customer->update([
                'email' => Str::slug($customer->full_name, '.') . '@example.com',
            ])
        );
    }

    /**
     * The three sales employees used as booking creators (created if missing).
     *
     * @return array<int, User>
     */
    private function staffTeam(): array
    {
        return [
            User::where('email', 'employee@alrahma.test')->firstOrFail(),
            $this->staff('Khaled Nasser', 'khaled@alrahma.test', '+97455502002'),
            $this->staff('Lina Haddad', 'lina@alrahma.test', '+97455502003'),
        ];
    }

    private function staff(string $name, string $email, string $phone, string $role = 'sales_employee', bool $active = true): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'phone' => $phone, 'is_active' => $active],
        );
        $user->syncRoles($role);

        return $user;
    }

    /**
     * A second sales manager and a deactivated employee (shows the Activate button and the grey badge).
     */
    private function createExtraStaff(): void
    {
        $this->staff('Sara Kamal', 'sara@alrahma.test', '+97455502004', 'sales_manager');
        $this->staff('Mona Salem', 'mona@alrahma.test', '+97455502005', 'sales_employee', active: false);
    }

    /**
     * An inactive destination and an inactive center: shows how "Inactive" looks in the lists.
     */
    private function createInactiveCatalog(): void
    {
        Destination::firstOrCreate(['name' => 'Trabzon'], [
            'name_ar' => 'طرابزون',
            'duration_weeks' => 2,
            'is_active' => false,
            'description' => 'Black Sea highlands and Uzungol lake. Not offered this season.',
        ]);

        DepartureCenter::firstOrCreate(['name' => 'Bursa Center'], ['city' => 'Bursa', 'is_active' => false]);
    }

    /**
     * @return array<string, DepartureCenter>
     */
    private function createCenters(): array
    {
        $centers = [];

        foreach (
            [
                'istanbul' => ['Istanbul Main Center', 'Istanbul'],
                'ankara' => ['Ankara Center', 'Ankara'],
                'izmir' => ['Izmir Center', 'Izmir'],
            ] as $key => [$name, $city]
        ) {
            $centers[$key] = DepartureCenter::firstOrCreate(
                ['name' => $name],
                ['city' => $city, 'is_active' => true],
            );
        }

        return $centers;
    }

    /**
     * The first three customers also get a login account (customer role).
     *
     * @return array<int, Customer>
     */
    private function createCustomers(): array
    {
        $service = app(CustomerService::class);

        $people = [
            ['Ahmad Hassan', 'Doha, Qatar'],
            ['Fatima Al-Ali', 'Al Wakrah, Qatar'],
            ['Omar Khalil', 'Lusail, Qatar'],
            ['Layla Mansour', 'Doha, Qatar'],
            ['Yusuf Demir', 'Istanbul, Turkey'],
            ['Maryam Saleh', 'Al Khor, Qatar'],
            ['Khaled Nasser', 'Doha, Qatar'],
            ['Noor Haddad', 'Amman, Jordan'],
            ['Ibrahim Qasem', 'Doha, Qatar'],
            ['Salma Rashid', 'Cairo, Egypt'],
            ['Hamza Idris', 'Doha, Qatar'],
            ['Dana Ayoub', 'Beirut, Lebanon'],
        ];

        $customers = [];

        foreach ($people as $i => [$name, $address]) {
            $number = $i + 1;
            $withAccount = $i < 3;

            $customers[$i] = $service->create([
                'full_name' => $name,
                'phone' => sprintf('+9745550%04d', 1000 + $number),
                'email' => $withAccount ? 'demo.customer' . $number . '@alrahma.test' : null,
                'address' => $address,
                'create_account' => $withAccount,
                'password' => 'password',
            ]);
        }

        return $customers;
    }

    /**
     * Key 99 is the customer of the base account customer@alrahma.test; 100-103 are new walk-in customers.
     * Their phones start at the extras marker number.
     *
     * @return array<int, Customer>
     */
    private function createExtraCustomers(): array
    {
        $service = app(CustomerService::class);

        $customers = [99 => $this->testCustomer()];

        $people = [
            100 => ['Rania Fouad', 'Doha, Qatar'],
            101 => ['Tariq Aziz', 'Al Rayyan, Qatar'],
            102 => ['Huda Said', 'Doha, Qatar'],
            103 => ['Bilal Karim', 'Umm Salal, Qatar'],
        ];

        foreach ($people as $key => [$name, $address]) {
            $customers[$key] = $service->create([
                'full_name' => $name,
                'phone' => sprintf('+9745550%04d', 3001 + ($key - 100)),
                'email' => null,
                'address' => $address,
                'create_account' => false,
            ]);
        }

        return $customers;
    }

    // ------------------------------------------------------------------
    // Trips
    // ------------------------------------------------------------------

    /**
     * [destination, center, type, capacity, seat price, offset]
     * Offset = days from today to the start date (negative = already finished).
     *
     * @return array<string, array>
     */
    private function mainTripSpecs(): array
    {
        return [
            'T1' => ['Cappadocia', 'istanbul', 'standard', 12, 900, -150],
            'T2' => ['Bursa', 'istanbul', 'business', 8, 600, -110],
            'T3' => ['Fethiye & Marmaris', 'ankara', 'standard', 10, 1100, -75],
            'T4' => ['Sapanca & Masukiye', 'istanbul', 'standard', 10, 450, -35],
            'T5' => ['Cappadocia', 'istanbul', 'business', 10, 1300, 21],
            'T6' => ['Princes Islands', 'istanbul', 'standard', 15, 350, 14],
            'T7' => ['Yalova', 'ankara', 'standard', 3, 400, 28],
            'T8' => ['Fethiye & Marmaris', 'izmir', 'business', 12, 1500, 45],
            'T9' => ['Sapanca & Masukiye', 'ankara', 'standard', 20, 500, 60],
            'T10' => ['Bursa', 'izmir', 'standard', 6, 550, 9],
        ];
    }

    /**
     * X3 never gets a booking (shows 0 / 10); X2 is filled to the last seat (shows Full).
     *
     * @return array<string, array>
     */
    private function extraTripSpecs(): array
    {
        return [
            'X1' => ['Princes Islands', 'istanbul', 'standard', 12, 380, 35],
            'X2' => ['Cappadocia', 'ankara', 'business', 8, 1450, 75],
            'X3' => ['Bursa', 'izmir', 'standard', 10, 520, 90],
            'X4' => ['Sapanca & Masukiye', 'istanbul', 'standard', 10, 430, -20],
            'X5' => ['Yalova', 'ankara', 'standard', 10, 380, -60],
        ];
    }

    /**
     * @param array<string, DepartureCenter> $centers
     * @param array<string, array>           $specs
     */
    private function createTrips(User $manager, array $centers, array $specs): void
    {
        $service = app(TripService::class);

        foreach ($specs as $key => [$destination, $center, $type, $capacity, $base, $offset]) {
            // Bookings need a future start date; finished trips are moved back in time later
            $start = today()->addDays($offset > 0 ? $offset : 30);

            $this->offsets[$key] = $offset;

            $this->trips[$key] = $service->create([
                'destination_id' => Destination::where('name', $destination)->firstOrFail()->id,
                'departure_center_id' => $centers[$center]->id,
                'type' => $type,
                'start_date' => $start->toDateString(),
                'capacity' => $capacity,
                'base_price' => $base,
                'price_land' => round($base * 0.08),
                'price_air' => round($base * 0.35),
                'price_single' => round($base * 0.20),
                'price_double' => round($base * 0.12),
                'price_breakfast' => round($base * 0.05),
            ], $manager);
        }
    }

    /**
     * Put the finished trips in the past (start/end dates) and close them.
     *
     * @param array<int, string> $keys
     */
    private function movePastTrips(array $keys): void
    {
        $service = app(TripService::class);

        foreach ($keys as $key) {
            $trip = $this->trips[$key]->fresh();
            $start = today()->addDays($this->offsets[$key]);
            $end = $start->copy()->addWeeks($trip->destination->duration_weeks);

            $trip->update(['start_date' => $start, 'end_date' => $end]);
            $service->close($trip);
        }
    }

    // ------------------------------------------------------------------
    // Bookings, payments, commissions
    // ------------------------------------------------------------------

    /**
     * pay: full | split (40% then the rest) | partial (50%) | none | cancel
     * ago: how many days ago the booking was made
     *
     * @return array<int, array{trip: string, customer: int, employee: int, seats: int, transport: string, room: string, breakfast: bool, pay: string, ago: int}>
     */
    private function pastBookings(): array
    {
        return [
            // T1 Cappadocia
            $this->b('T1', 0, 0, 2, 'air', 'double', true, 'full', 168),
            $this->b('T1', 1, 1, 3, 'land', 'double', false, 'split', 166),
            $this->b('T1', 2, 0, 2, 'air', 'single', true, 'full', 163),
            $this->b('T1', 3, 2, 1, 'air', 'single', false, 'full', 160),
            $this->b('T1', 4, 1, 2, 'land', 'double', true, 'split', 158),
            // T2 Bursa (business)
            $this->b('T2', 5, 2, 2, 'air', 'double', true, 'full', 128),
            $this->b('T2', 6, 0, 2, 'air', 'double', false, 'split', 125),
            $this->b('T2', 7, 1, 1, 'air', 'single', true, 'full', 121),
            $this->b('T2', 8, 2, 2, 'land', 'double', false, 'full', 118),
            // T3 Fethiye & Marmaris
            $this->b('T3', 9, 0, 2, 'air', 'double', true, 'full', 95),
            $this->b('T3', 10, 1, 2, 'land', 'double', true, 'split', 92),
            $this->b('T3', 11, 2, 3, 'air', 'double', false, 'full', 90),
            $this->b('T3', 0, 0, 1, 'air', 'single', true, 'full', 87),
            $this->b('T3', 1, 1, 2, 'land', 'single', false, 'split', 85),
            // T4 Sapanca & Masukiye
            $this->b('T4', 2, 2, 2, 'land', 'double', true, 'full', 50),
            $this->b('T4', 3, 0, 2, 'air', 'double', false, 'full', 47),
            $this->b('T4', 4, 1, 1, 'land', 'single', false, 'full', 45),
            $this->b('T4', 5, 2, 3, 'air', 'double', true, 'split', 43),
        ];
    }

    /**
     * @return array<int, array{trip: string, customer: int, employee: int, seats: int, transport: string, room: string, breakfast: bool, pay: string, ago: int}>
     */
    private function upcomingBookings(): array
    {
        return [
            // T5 Cappadocia (business)
            $this->b('T5', 6, 0, 2, 'air', 'double', true, 'full', 18),
            $this->b('T5', 7, 1, 3, 'air', 'double', true, 'partial', 12),
            $this->b('T5', 8, 2, 2, 'air', 'single', false, 'partial', 9),
            // T6 Princes Islands
            $this->b('T6', 9, 1, 2, 'land', 'double', true, 'full', 20),
            $this->b('T6', 10, 0, 2, 'land', 'double', false, 'split', 16),
            $this->b('T6', 11, 2, 3, 'air', 'double', true, 'partial', 11),
            $this->b('T6', 0, 1, 1, 'land', 'single', false, 'none', 6),
            $this->b('T6', 3, 0, 2, 'land', 'double', false, 'cancel', 14),
            // T7 Yalova (3 seats: ends up Full)
            $this->b('T7', 4, 2, 2, 'air', 'double', true, 'full', 8),
            $this->b('T7', 5, 0, 1, 'land', 'single', false, 'partial', 5),
            // T8 Fethiye & Marmaris (business)
            $this->b('T8', 1, 1, 2, 'air', 'double', true, 'partial', 7),
            $this->b('T8', 2, 2, 2, 'air', 'single', true, 'none', 4),
            $this->b('T8', 6, 0, 2, 'air', 'double', false, 'cancel', 10),
            // T10 Bursa
            $this->b('T10', 7, 2, 2, 'land', 'double', true, 'full', 7),
            $this->b('T10', 8, 1, 2, 'land', 'single', false, 'partial', 3),
        ];
    }

    /**
     * Customer 99 is the base account customer@alrahma.test: two confirmed (and evaluated) trips.
     *
     * @return array<int, array{trip: string, customer: int, employee: int, seats: int, transport: string, room: string, breakfast: bool, pay: string, ago: int}>
     */
    private function extraPastBookings(): array
    {
        return [
            // X4 Sapanca & Masukiye (finished 20 days ago)
            $this->b('X4', 99, 0, 2, 'air', 'double', true, 'full', 38),
            $this->b('X4', 100, 1, 2, 'land', 'double', false, 'split', 36),
            $this->b('X4', 101, 2, 1, 'land', 'single', false, 'full', 33),
            $this->b('X4', 102, 0, 2, 'air', 'single', true, 'full', 31),
            // X5 Yalova (finished 60 days ago)
            $this->b('X5', 99, 1, 1, 'air', 'single', true, 'full', 78),
            $this->b('X5', 103, 0, 3, 'land', 'double', true, 'split', 75),
            $this->b('X5', 100, 2, 2, 'air', 'double', false, 'full', 72),
            $this->b('X5', 101, 1, 2, 'land', 'double', false, 'full', 70),
        ];
    }

    /**
     * The base customer gets every status: pending with a partial payment, pending unpaid and cancelled.
     *
     * @return array<int, array{trip: string, customer: int, employee: int, seats: int, transport: string, room: string, breakfast: bool, pay: string, ago: int}>
     */
    private function extraUpcomingBookings(): array
    {
        return [
            // X1 Princes Islands
            $this->b('X1', 99, 0, 2, 'land', 'double', true, 'partial', 6),
            $this->b('X1', 100, 1, 2, 'land', 'double', false, 'full', 5),
            $this->b('X1', 101, 2, 3, 'land', 'single', false, 'none', 3),
            $this->b('X1', 99, 2, 1, 'land', 'single', false, 'cancel', 8),
            // X2 Cappadocia (business): 8 seats in total, so the trip ends up Full
            $this->b('X2', 99, 1, 2, 'air', 'double', true, 'none', 2),
            $this->b('X2', 102, 0, 2, 'air', 'double', true, 'partial', 4),
            $this->b('X2', 103, 2, 4, 'air', 'double', true, 'full', 3),
        ];
    }

    /**
     * @return array{trip: string, customer: int, employee: int, seats: int, transport: string, room: string, breakfast: bool, pay: string, ago: int}
     */
    private function b(string $trip, int $customer, int $employee, int $seats, string $transport, string $room, bool $breakfast, string $pay, int $ago): array
    {
        return compact('trip', 'customer', 'employee', 'seats', 'transport', 'room', 'breakfast', 'pay', 'ago');
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function runBookings(array $rows): void
    {
        $bookings = app(BookingService::class);

        foreach ($rows as $i => $row) {
            $employee = $this->employees[$row['employee']];
            $madeAt = now()->subDays($row['ago'])->setTime(9 + ($i % 8), 10 + ($i * 7) % 50);

            $booking = $bookings->create([
                'trip_id' => $this->trips[$row['trip']]->id,
                'customer_id' => $this->customers[$row['customer']]->id,
                'seats' => $row['seats'],
                'transport_type' => $row['transport'],
                'room_type' => $row['room'],
                'with_breakfast' => $row['breakfast'],
                'notes' => null,
            ], $employee);

            $lastDate = $madeAt->copy();

            if ($row['pay'] === 'cancel') {
                $bookings->cancel($booking);
                $lastDate = $madeAt->copy()->addDays(2);
                DB::table('bookings')->where('id', $booking->id)->update(['cancelled_at' => $this->past($lastDate)]);
            } else {
                $lastDate = $this->payBooking($booking, $employee, $row['pay'], $madeAt);
            }

            $this->backdate($booking, $madeAt, $lastDate, $row['pay']);
        }
    }

    private function payBooking(Booking $booking, User $employee, string $plan, Carbon $madeAt): Carbon
    {
        $payments = app(PaymentService::class);
        $total = (float) $booking->total_amount;
        $lastDate = $madeAt->copy();

        $amounts = match ($plan) {
            'full' => [$total],
            'split' => [round($total * 0.4, 2), round($total - round($total * 0.4, 2), 2)],
            'partial' => [round($total * 0.5, 2)],
            default => [],
        };

        foreach ($amounts as $n => $amount) {
            $lastDate = $this->past($madeAt->copy()->addDays(1 + $n * 9));

            $payments->record($booking, [
                'amount' => $amount,
                'method' => PaymentMethod::cases()[$this->paymentCounter++ % 3]->value,
                'paid_at' => $lastDate,
                'notes' => null,
            ], $employee);
        }

        return $lastDate;
    }

    /**
     * The services stamp "now"; move the timestamps back so lists and charts show a real history.
     */
    private function backdate(Booking $booking, Carbon $madeAt, Carbon $lastDate, string $plan): void
    {
        $confirmed = in_array($plan, ['full', 'split'], true);

        DB::table('bookings')->where('id', $booking->id)->update([
            'created_at' => $this->past($madeAt),
            'updated_at' => $this->past($lastDate),
            'confirmed_at' => $confirmed ? $this->past($lastDate) : null,
        ]);

        DB::table('payments')->where('booking_id', $booking->id)->update([
            'created_at' => DB::raw('paid_at'),
            'updated_at' => DB::raw('paid_at'),
        ]);

        DB::table('commissions')->where('booking_id', $booking->id)->update([
            'created_at' => $this->past($lastDate),
            'updated_at' => $this->past($lastDate),
        ]);
    }

    /**
     * Never return a moment in the future.
     */
    private function past(Carbon $date): Carbon
    {
        return $date->gt(now()) ? now()->subMinute() : $date;
    }

    // ------------------------------------------------------------------
    // Evaluations and quotes
    // ------------------------------------------------------------------

    /**
     * Every confirmed booking of a finished trip gets an evaluation link;
     * most customers have already answered it, a few have not.
     *
     * @param array<int, string> $tripKeys
     */
    private function createEvaluations(array $tripKeys): void
    {
        $service = app(EvaluationService::class);

        $ratings = [5, 4, 5, 3, 4, 5, 4, 2, 5, 4, 3, 5];
        $comments = [
            'Wonderful trip, very well organised.',
            'Great hotel and friendly guide.',
            'Everything was perfect, thank you!',
            'Good overall, but the pick-up was late.',
            'Loved the scenery. Will book again.',
            null,
            'Nice trip, breakfast could be better.',
            'The transport was uncomfortable.',
        ];

        $bookings = Booking::with('trip')
            ->whereIn('trip_id', collect($tripKeys)->map(fn($key) => $this->trips[$key]->id))
            ->where('status', 'confirmed')
            ->orderBy('created_at')
            ->get();

        foreach ($bookings as $i => $booking) {
            $evaluation = $service->request($booking);
            $sentAt = $this->past($booking->trip->end_date->copy()->addDays(2)->setTime(10, 0));

            DB::table('evaluations')->where('id', $evaluation->id)->update(['sent_at' => $sentAt]);

            // Every fifth customer has not answered yet
            if ($i % 5 === 4) {
                continue;
            }

            $service->submit($evaluation->fresh(), [
                'rating' => $ratings[$i % count($ratings)],
                'comment' => $comments[$i % count($comments)],
            ]);

            DB::table('evaluations')->where('id', $evaluation->id)->update([
                'submitted_at' => $this->past($sentAt->copy()->addDays(1 + $i % 4)),
            ]);
        }
    }

    private function createQuotes(): void
    {
        $this->quote('T9', 3, 0, 2, 'air', 'double', true);
        $this->quote('T5', 9, 1, 2, 'air', 'single', false);
        $this->quote('T6', 11, 2, 4, 'land', 'double', true);

        // One quote that was accepted: it becomes a (pending) booking
        $accepted = $this->quote('T9', 10, 0, 3, 'land', 'double', true);
        app(QuoteService::class)->convert($accepted, $this->employees[0]);

        // One quote that nobody answered in time
        $expired = $this->quote('T9', 5, 2, 2, 'land', 'single', false);
        DB::table('saved_quotes')->where('id', $expired->id)->update([
            'valid_until' => today()->subDays(3),
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);
    }

    private function quote(string $trip, int $customer, int $employee, int $seats, string $transport, string $room, bool $breakfast): SavedQuote
    {
        return app(QuoteService::class)->create([
            'trip_id' => $this->trips[$trip]->id,
            'customer_id' => $this->customers[$customer]->id,
            'seats' => $seats,
            'transport_type' => $transport,
            'room_type' => $room,
            'with_breakfast' => $breakfast,
        ], $this->employees[$employee]);
    }
}
