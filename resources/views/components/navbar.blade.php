<nav class="navbar navbar-dark bg-dark px-3">
    <span class="navbar-brand mb-0 h1">{{ config('app.name') }}</span>

    <div class="d-flex align-items-center gap-3">
        <span class="text-white-50 small">
            {{ auth()->user()->name }}
            @if ($role = auth()->user()->getRoleNames()->first())
                <span class="badge bg-secondary">{{ str($role)->headline() }}</span>
            @endif
        </span>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-light btn-sm">Sign out</button>
        </form>
    </div>
</nav>
