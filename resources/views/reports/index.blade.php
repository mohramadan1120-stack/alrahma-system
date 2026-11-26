{{-- Page: reports. Figures as numbers, charts and rankings (managers and admins). --}}
@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    {{-- Headline numbers --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Revenue received" :value="number_format($summary['revenue'], 2)" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Outstanding on pending" :value="number_format($summary['outstanding'], 2)" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Confirmed bookings" :value="$summary['confirmed']" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Average rating" :value="$summary['rating'] ? number_format($summary['rating'], 1) . ' / 5' : '-'" /></div>
    </div>

    {{-- Charts --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted">Revenue per month</h2>
                    <div style="height: 280px;"><canvas id="revenueChart"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted">Bookings by status</h2>
                    <div style="height: 280px;"><canvas id="statusChart"></canvas></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Destination ranking --}}
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted">Top destinations</h2>

                    @if ($destinations->isEmpty())
                        <p class="text-muted mb-0">No bookings yet.</p>
                    @else
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Destination</th>
                                    <th class="text-center">Bookings</th>
                                    <th class="text-center">Seats</th>
                                    <th class="text-end">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($destinations as $destination)
                                    <tr>
                                        <td>{{ $destination->name }}</td>
                                        <td class="text-center">{{ $destination->bookings }}</td>
                                        <td class="text-center">{{ $destination->seats }}</td>
                                        <td class="text-end">{{ number_format($destination->revenue, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>

        {{-- Employee ranking --}}
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted">Sales employees</h2>

                    @if ($employees->isEmpty())
                        <p class="text-muted mb-0">No commissions yet.</p>
                    @else
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th class="text-center">Confirmed bookings</th>
                                    <th class="text-end">Commission</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($employees as $employee)
                                    <tr>
                                        <td>{{ $employee->name }}</td>
                                        <td class="text-center">{{ $employee->bookings }}</td>
                                        <td class="text-end">{{ number_format($employee->commission, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>

        {{-- Upcoming trips occupancy --}}
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted">Upcoming trips: seats filled</h2>

                    @forelse ($trips as $trip)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small">
                                <span>{{ $trip['code'] }} - {{ $trip['destination'] }} <span
                                        class="text-muted">({{ $trip['date'] }})</span></span>
                                <span>{{ $trip['booked'] }} / {{ $trip['capacity'] }} ({{ $trip['percent'] }}%)</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar" style="width: {{ $trip['percent'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No upcoming trips.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

{{-- Chart.js is loaded only on this page (see @stack in the layout) --}}
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        new Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: {
                labels: @json($revenue['labels']),
                datasets: [{
                    label: 'Revenue',
                    data: @json($revenue['values']),
                    backgroundColor: '#0d6efd'
                }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
            },
        });

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: @json($statuses['labels']),
                datasets: [{
                    data: @json($statuses['values']),
                    backgroundColor: ['#ffc107', '#198754', '#dc3545']
                }],
            },
            options: {
                maintainAspectRatio: false
            },
        });
    </script>
@endpush
