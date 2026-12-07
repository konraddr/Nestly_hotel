{{-- ZAŚLEPKA – prawdziwe komunikaty robi Daniel (T42) --}}
@if (session('status'))
    <div class="callout" role="status">{{ session('status') }}</div>
@endif
