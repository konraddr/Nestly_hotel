@extends('layouts.account')

@section('title', 'Pomoc i zgłoszenia')
@section('route', 'reports')

{{-- T90: lista zgłoszeń użytkownika + szybkie wejście w zgłoszenie do administratora --}}
@section('panel')
    @php
        use App\Enums\ReportStatus;
        $tone = fn (ReportStatus $status) => match ($status) {
            ReportStatus::Pending => 'amber',
            ReportStatus::Resolved => 'green',
            ReportStatus::Rejected => 'red',
        };
    @endphp

    <x-ui.page-title eyebrow="Konto" title="Pomoc i zgłoszenia"
                     text="Masz problem z aplikacją, płatnością, kontem albo ofertą? Napisz do administratora Nestly.">
        <x-slot:actions>
            <x-ui.button :href="route('manage.reports.create')" icon="flag">Nowe zgłoszenie</x-ui.button>
        </x-slot:actions>
    </x-ui.page-title>

    <div class="help-cards">
        @foreach ([
            ['card', 'Płatności i zwroty', 'platnosci'],
            ['settings', 'Błąd w aplikacji', 'problem_techniczny'],
            ['lock', 'Konto i logowanie', 'konto'],
            ['flag', 'Podejrzana oferta', 'podejrzana_oferta'],
        ] as [$icon, $label, $type])
            <a href="{{ route('manage.reports.create', ['type' => $type]) }}" class="help-card">
                <span class="menu-icon"><x-ui.icon :name="$icon" :size="18" /></span>
                <strong>{{ $label }}</strong>
                <x-ui.icon name="right" :size="16" />
            </a>
        @endforeach
    </div>

    <x-ui.panel title="Moje zgłoszenia" :text="$reports->isEmpty() ? null : 'Status zmienia administrator – dostaniesz powiadomienie.'">
        @if ($reports->isEmpty())
            <x-ui.empty icon="flag" title="Nie masz jeszcze zgłoszeń" text="Gdy coś nie działa, wyślij zgłoszenie – odpowiemy w aplikacji." />
        @else
            <div class="table reports-table">
                <div class="table-row head">
                    <span>Zgłoszenie</span>
                    <span>Dotyczy</span>
                    <span>Wysłano</span>
                    <span>Status</span>
                </div>
                @foreach ($reports as $report)
                    <a class="table-row" href="{{ route('manage.reports.show', $report) }}">
                        <span>
                            <strong>{{ $report->title?->label() ?? 'Zgłoszenie' }}</strong>
                            <small>{{ \Illuminate\Support\Str::limit($report->reason, 80) }}</small>
                        </span>
                        <span>{{ $report->hotel?->name ?? 'Nestly (ogólne)' }}</span>
                        <span>{{ $report->created_at?->format('d.m.Y H:i') }}</span>
                        <span><x-ui.pill :color="$tone($report->status)"><i></i>{{ $report->status->label() }}</x-ui.pill></span>
                    </a>
                @endforeach
            </div>
        @endif
    </x-ui.panel>
@endsection
