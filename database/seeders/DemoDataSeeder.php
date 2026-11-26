<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\DepartureCenter;
use App\Models\Destination;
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

/**
 * Fills the system with realistic demo data so every page has something to show:
 * staff, departure centers, customers, trips, bookings, payments, commissions,
 * saved quotes and evaluations.
 *
 * It goes through the real services (TripService, BookingService, PaymentService...),
 * so every rule of the system is applied exactly as in normal use.
 *
 * Run:  php artisan db:seed --class=DemoDataSeeder
 * Safe to run once; a second run is skipped (it detects the first demo customer).
 */
class DemoDataSeeder extends Seeder
{
    private const MARKER_PHONE = '+97455501001';

    /** @var array<string, Trip> */
    private array $trips = [];

    /** @var array<int, Customer> */
    private array $customers = [];

    /** @var array<int, User> */
    private array $employees = [];

    private int $paymentCounter = 0;

    public function run(): void
    {
        // Roles, destinations, settings and the four base accounts (all idempotent)
        $this->call(DatabaseSeeder::class);

        if (Customer::where('phone', self::MARKER_PHONE)->exists()) {
            $this->command?->warn('Demo data already exists - nothing was added.');

            return;
        }

        $manager = User::where('email', 'manager@alrahma.test')->firstOrFail();

        $this->employees = [
            User::where('email', 'employee@alrahma.test')->firstOrFail(),
            $this->staff('Khaled Nasser', 'khaled@alrahma.test', '+97455502002'),
            $this->staff('Lina Haddad', 'lina@alrahma.test', '+97455502003'),
        ];

        $centers = $this->createCenters();
        $this->customers = $this->createCustomers();
        $this->createTrips($manager, $centers);

        $pastKeys = ['T1', 'T2', 'T3', 'T4'];

        // 1) Bookings of trips that "already happened" (made while their dates were still in the future)
        $this->runBookings($this->pastBookings());

        // 2) Move those trips into the past and close them, then collect evaluations
        $this->movePastTrips($pastKeys);
        $this->createEvaluations($pastKeys);

        // 3) Bookings of upcoming trips, then saved quotes
        $this->runBookings($this->upcomingBookings());
        $this->createQuotes();

        $this->command?->info('Demo data created: 3 staff, 12 customers, 10 trips, '
            . Booking::count() . ' bookings, payments, commissions, quotes and evaluations.');
        $this->command?->info('Logins (password: "password"): admin@ / manager@ / employee@ / customer@alrahma.test');
    }

    // ------------------------------------------------------------------
    // Master data
    // ------------------------------------------------------------------

    private function staff(string $name, string $email, string $phone): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'phone' => $phone],
        );
        $user->syncRoles('sales_employee');

        return $user;
    }

    /**
     * @return array<string, DepartureCenter>
     */
    private function createCenters(): array
    {
        $centers = [];

        foreach ([
            'istanbul' => ['Istanbul Main Center', 'Istanbul'],
            'ankara' => ['Ankara Center', 'Ankara'],
            'izmir' => ['Izmir Center', 'Izmir'],
        ] as $key => [$name, $city]) {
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

    // ------------------------------------------------------------------
    // Trips
    // ------------------------------------------------------------------

    /**
     * Offset = days from today to the start date (negative = already finished).
     *
     * @param array<string, DepartureCenter> $centers
     */
    private function createTrips(User $manager, array $centers): void
    {
        $specs = [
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

        $service = app(TripService::class);

        foreach ($specs as $key => [$destination, $center, $type, $capacity, $base, $offset]) {
            // Bookings need a future start date; past trips are moved back in time later
            $start = today()->addDays($offset > 0 ? $offset : 30);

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
        $offsets = ['T1' => -150, 'T2' => -110, 'T3' => -75, 'T4' => -35];
        $service = app(TripService::class);

        foreach ($keys as $key) {
            $trip = $this->trips[$key]->fresh();
            $start = today()->addDays($offsets[$key]);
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
        $service = app(QuoteService::class);

        $make = fn(string $trip, int $customer, int $employee, int $seats, string $transport, string $room, bool $breakfast) => $service->create([
            'trip_id' => $this->trips[$trip]->id,
            'customer_id' => $this->customers[$customer]->id,
            'seats' => $seats,
            'transport_type' => $transport,
            'room_type' => $room,
            'with_breakfast' => $breakfast,
        ], $this->employees[$employee]);

        $make('T9', 3, 0, 2, 'air', 'double', true);
        $make('T5', 9, 1, 2, 'air', 'single', false);
        $make('T6', 11, 2, 4, 'land', 'double', true);

        // One quote that was accepted: it becomes a (pending) booking
        $accepted = $make('T9', 10, 0, 3, 'land', 'double', true);
        $service->convert($accepted, $this->employees[0]);

        // One quote that nobody answered in time
        $expired = $make('T9', 5, 2, 2, 'land', 'single', false);
        DB::table('saved_quotes')->where('id', $expired->id)->update([
            'valid_until' => today()->subDays(3),
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);
    }
}
