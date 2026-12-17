@extends('layouts.host')

@section('title', 'Panel zgłoszeń')
@section('route', 'admin')

@section('panel')
@php
    use App\Enums\ReportStatus;
    use App\Enums\ReportTitle;

    $titleLabel = function (ReportTitle $title): string {
        return match ($title) {
            ReportTitle::HotelNieOdpowiada => 'Hotel nie odpowiada',
            ReportTitle::ToksycznyKomentarz => 'Toksyczny komentarz',
            ReportTitle::Inne => 'Inne',
        };
    };

    $statusTone = function (ReportStatus $status): string {
        return match ($status) {
            ReportStatus::Pending => 'amber',
            ReportStatus::Resolved => 'green',
            ReportStatus::Rejected => 'red',
        };
    };

    $currentStatus = request('status');
@endphp

<x-ui.page-title
    eyebrow="Administracja"
    title="System zgłoszeń"
    text="Przeglądaj zgłoszenia użytkowników i zmieniaj ich status."
>
    <x-slot:actions>
        <x-ui.button variant="ghost" href="{{ route('manage.admin.index') }}">Przegląd</x-ui.button>
        @if (Route::has('manage.admin.reviews.index'))
            <x-ui.button variant="ghost" href="{{ route('manage.admin.reviews.index') }}">Moderacja opinii</x-ui.button>
        @endif
    </x-slot:actions>
</x-ui.page-title>

<div class="segmented small" style="margin-bottom:18px;display:inline-flex">
    <a href="{{ route('manage.admin.reports.index') }}"
       class="{{ ! $currentStatus ? 'current' : '' }}"
       style="text-decoration:none;height:34px;padding:0 12px;display:inline-flex;align-items:center;border-radius:10px;font-size:12px;font-weight:700;color:inherit">
        Wszystkie
    </a>
    @foreach (ReportStatus::cases() as $statusCase)
        <a href="{{ route('manage.admin.reports.index', ['status' => $statusCase->value]) }}"
           class="{{ $currentStatus === $statusCase->value ? 'current' : '' }}"
           style="text-decoration:none;height:34px;padding:0 12px;display:inline-flex;align-items:center;border-radius:10px;font-size:12px;font-weight:700;color:inherit">
            {{ $statusCase->label() }}
        </a>
    @endforeach
</div>

<x-ui.panel title="Lista zgłoszeń" text="Kliknij zgłoszenie, aby zobaczyć szczegóły. Status zmienisz poniżej lub na stronie zgłoszenia.">
    <div class="ticket-list" style="border:0;padding:0">
        @forelse ($reports as $report)
            @php
                $tone = $statusTone($report->status);
                $subject = $titleLabel($report->title);
            @endphp
            <div class="ticket-item" style="cursor:default">
                <span>
                    <small>#{{ $report->id }} · {{ $report->user?->name ?? 'Gość' }}</small>
                    <x-ui.pill :color="$tone"><i></i>{{ $report->status->label() }}</x-ui.pill>
                </span>
                <strong>
                    <a href="{{ route('manage.reports.show', $report) }}" style="color:inherit;text-decoration:none">
                        {{ $subject }}
                    </a>
                </strong>
                <span class="ticket-meta">
                    <span>{{ \Illuminate\Support\Str::limit($report->reason, 90) }}</span>
                    <small>{{ $report->created_at->format('d.m.Y H:i') }}</small>
                </span>

                @if ($report->review)
                    <span class="ticket-meta">
                        <span class="muted small">
                            Opinia #{{ $report->review->id }}
                            @if ($report->review->user)
                                — {{ $report->review->user->name }}
                            @endif
                        </span>
                        @if ($report->review->is_banned)
                            <x-ui.pill color="red">Ukryta</x-ui.pill>
                        @endif
                    </span>
                @endif

                @if ($report->hotel)
                    <span class="ticket-meta">
                        <span class="muted small">{{ $report->hotel->name }} · {{ $report->hotel->city }}</span>
                    </span>
                @endif

                <form action="{{ route('manage.admin.reports.update-status', $report) }}" method="POST"
                      style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:10px">
                    @csrf
                    @method('PATCH')
                    @if ($currentStatus)
                        <input type="hidden" name="status_filter" value="{{ $currentStatus }}">
                    @endif
                    <label class="field" style="margin:0;min-width:9rem;flex:0 0 auto">
                        <span class="visually-hidden">Status</span>
                        <select name="status" required>
                            @foreach (ReportStatus::cases() as $statusCase)
                                <option value="{{ $statusCase->value }}" @selected($report->status === $statusCase)>
                                    {{ $statusCase->label() }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <x-ui.button type="submit" size="small">Zapisz status</x-ui.button>
                    <x-ui.button variant="ghost" size="small" href="{{ route('manage.reports.show', $report) }}">
                        Szczegóły
                    </x-ui.button>
                </form>
            </div>
        @empty
            <x-ui.empty
                icon="flag"
                title="Brak zgłoszeń"
                text="Nie ma zgłoszeń spełniających wybrany filtr."
            />
        @endforelse
    </div>

    @if ($reports->hasPages())
        <div class="panel-foot" style="justify-content:center">
            {{ $reports->links() }}
        </div>
    @endif
</x-ui.panel>

<style>
    .visually-hidden {
        position: absolute !important;
        width: 1px; height: 1px;
        padding: 0; margin: -1px;
        overflow: hidden; clip: rect(0, 0, 0, 0);
        white-space: nowrap; border: 0;
    }
    .segmented a.current {
        background: var(--ink);
        color: #fff !important;
    }
</style>
@endsection
