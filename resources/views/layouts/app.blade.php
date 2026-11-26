<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <x-navbar />

    <div class="container-fluid">
        <div class="row">
            <aside class="col-md-3 col-lg-2 bg-white border-end p-3">
                <x-sidebar />
            </aside>

            <main class="col-md-9 col-lg-10 p-4">
                @if (session('success'))
                    <x-alert type="success">{{ session('success') }}</x-alert>
                @endif

                @if (session('error'))
                    <x-alert type="danger">{{ session('error') }}</x-alert>
                @endif

                {{-- Errors raised by services that do not belong to a specific form field --}}
                @foreach (['booking', 'evaluation'] as $key)
                    @if ($errors->has($key))
                        <x-alert type="danger">{{ $errors->first($key) }}</x-alert>
                    @endif
                @endforeach

                <h1 class="h3 mb-4">@yield('title')</h1>

                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    {{-- Page-specific scripts (for example the report charts) --}}
    @stack('scripts')
</body>

</html>
