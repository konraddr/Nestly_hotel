@extends('layouts.account')

@section('title', 'Zgłoszenie #'.$report->id)
@section('route', 'reports')

@section('panel')
@php
    use App\Enums\ReportStatus;
    use App\Enums\ReportTitle;

    $report->loadMissing(['user', 'hotel', 'review.user']);

    $titleLabel = match ($report->title) {
        ReportTitle::HotelNieOdpowiada => 'Hotel nie odpowiada',
        ReportTitle::ToksycznyKomentarz => 'Toksyczny komentarz',
        ReportTitle::Inne => 'Inne',
    };

    $statusTone = match ($report->status) {
        ReportStatus::Pending => 'amber',
        ReportStatus::Resolved => 'green',
        ReportStatus::Rejected => 'red',
    };

    $reporterName = trim(($report->user?->name ?? 'Użytkownik').' '.($report->user?->last_name ?? ''));
    $reporterInitials = mb_strtoupper(
        mb_substr($report->user?->name ?? 'U', 0, 1).
        mb_substr($report->user?->last_name ?? ($report->user?->name ?? 'N'), 0, 1)
    );
    $statusChanged = $report->updated_at && $report->created_at
        && $report->updated_at->gt($report->created_at->copy()->addSecond());
@endphp

<x-ui.page-title
    eyebrow="Zgłoszenia"
    title="Zgłoszenie #{{ $report->id }}"
    text="{{ $titleLabel }} · {{ $report->created_at->format('d.m.Y H:i') }}"
>
    <x-slot:actions>
        <x-ui.pill :color="$statusTone"><i></i>{{ $report->status->label() }}</x-ui.pill>
        @can('moderate', App\Models\Report::class)
            <x-ui.button variant="ghost" size="small" href="{{ route('manage.admin.reports.index') }}">
                Panel zgłoszeń
            </x-ui.button>
        @else
            <x-ui.button variant="ghost" size="small" href="{{ route('notifications.index') }}">
                Powiadomienia
            </x-ui.button>
        @endcan
        <x-ui.button href="{{ route('manage.reports.create') }}" icon="plus" size="small">
            Nowe
        </x-ui.button>
    </x-slot:actions>
</x-ui.page-title>

<div class="tickets" style="grid-template-columns:minmax(0,1fr)">
    <section class="ticket-detail panel">
        <div class="ticket-head">
            <div>
                <small class="muted">
                    #{{ $report->id }} · {{ $titleLabel }}
                    @if ($report->hotel)
                        · <a href="{{ route('hotels.show', $report->hotel) }}">{{ $report->hotel->name }}</a>
                    @endif
                </small>
                <h2>{{ $titleLabel }}</h2>
            </div>
            <div class="ticket-controls">
                <x-ui.pill :color="$statusTone"><i></i>{{ $report->status->label() }}</x-ui.pill>

                @can('updateStatus', $report)
                    <form action="{{ route('manage.reports.update-status', $report) }}" method="POST"
                          style="display:inline-flex;align-items:center;gap:8px">
                        @csrf
                        @method('PATCH')
                        <label class="field" style="margin:0;min-width:9rem">
                            <span class="visually-hidden">Status</span>
                            <select name="status" required>
                                @foreach (ReportStatus::cases() as $statusCase)
                                    <option value="{{ $statusCase->value }}" @selected($report->status === $statusCase)>
                                        {{ $statusCase->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <x-ui.button type="submit" size="small">Zapisz</x-ui.button>
                    </form>
                @endcan
            </div>
        </div>

        @if ($report->hotel || $report->review)
            <div class="thread-context" style="margin:16px 0 0">
                <span class="avatar">{{ mb_strtoupper(mb_substr($report->hotel?->name ?? 'ZG', 0, 2)) }}</span>
                <div>
                    @if ($report->hotel)
                        <strong>{{ $report->hotel->name }}</strong>
                        <small>{{ $report->hotel->city }}</small>
                    @endif
                    @if ($report->review)
                        <small>
                            Opinia #{{ $report->review->id }}
                            @if ($report->review->user)
                                — {{ $report->review->user->name }}
                            @endif
                            @if ($report->review->is_banned)
                                · ukryta
                            @endif
                        </small>
                    @endif
                </div>
            </div>
        @endif

        <div class="timeline">
            <div class="timeline-item">
                <span class="avatar sm">{{ $reporterInitials }}</span>
                <div>
                    <strong>
                        {{ $reporterName }}
                        <small>{{ $report->created_at->format('d.m.Y H:i') }}</small>
                    </strong>
                    <p>{{ $report->reason }}</p>
                </div>
            </div>

            @if ($report->status === ReportStatus::Pending && ! $statusChanged)
                <div class="timeline-item support">
                    <span class="avatar sm support">
                        <x-ui.icon name="logo" :size="13" />
                    </span>
                    <div>
                        <strong>
                            Wsparcie Nestly
                            <small>automatycznie</small>
                        </strong>
                        <p>
                            Dziękujemy za zgłoszenie. Konsultant zajmie się sprawą
                            i zaktualizuje status, gdy będzie postęp.
                        </p>
                    </div>
                </div>
            @endif

            @if ($statusChanged)
                <div class="timeline-item support">
                    <span class="avatar sm support">
                        <x-ui.icon name="logo" :size="13" />
                    </span>
                    <div>
                        <strong>
                            Wsparcie Nestly
                            <small>{{ $report->updated_at->format('d.m.Y H:i') }}</small>
                        </strong>
                        <p>
                            Status zgłoszenia zmieniono na
                            <strong>{{ $report->status->label() }}</strong>.
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>

<style>
    .visually-hidden {
        position: absolute !important;
        width: 1px; height: 1px;
        padding: 0; margin: -1px;
        overflow: hidden; clip: rect(0, 0, 0, 0);
        white-space: nowrap; border: 0;
    }
</style>
@endsection
