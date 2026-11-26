{{--
    Sidebar menu built from config/menu.php.
    An item appears only if its route exists and the user holds any of its permissions.
--}}
<nav class="nav nav-pills flex-column gap-1">
    @foreach (config('menu') as $item)
        @php
            // "permission" may be null, one name, or a list of names
            $permissions = (array) $item['permission'];
            $allowed = ! $permissions || auth()->user()->hasAnyPermission($permissions);

            // "bookings.index" also highlights on every other "bookings.*" page (show, create...)
            $section = (string) str($item['route'])->before('.')->append('.*');
        @endphp

        @if ($allowed && Route::has($item['route']))
            <a href="{{ route($item['route']) }}"
               class="nav-link {{ request()->routeIs($item['route'], $section) ? 'active' : 'text-dark' }}">
                {{ $item['label'] }}
            </a>
        @endif
    @endforeach
</nav>
