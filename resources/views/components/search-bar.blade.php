{{--
    Search box for list pages. Submits ?q=... with GET so results can be bookmarked.

    Props:
      action      - URL of the list page
      placeholder - hint text inside the box
--}}
@props(['action', 'placeholder' => 'Search...'])

<form method="GET" action="{{ $action }}" class="d-flex gap-2">
    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ $placeholder }}"
        aria-label="Search">
    <button type="submit" class="btn btn-outline-secondary">Search</button>

    {{-- Shown only while a search is active, to get back to the full list --}}
    @if (request('q'))
        <a href="{{ $action }}" class="btn btn-outline-secondary">Clear</a>
    @endif
</form>
