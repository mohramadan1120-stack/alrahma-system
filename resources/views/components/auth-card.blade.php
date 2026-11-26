@props(['title', 'subtitle' => null])

<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-11 col-sm-8 col-md-6 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h1 class="h4 text-center mb-1">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="text-center text-muted mb-4">{{ $subtitle }}</p>
                    @endif

                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</div>
