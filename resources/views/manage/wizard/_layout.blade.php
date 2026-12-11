{{--
    Szkielet kreatora oferty (T54, Piotr) – wspólny dla kroków 1–3 (Piotr) i 4–6 (Daniel).
    Widok kroku: @extends('manage.wizard._layout') + @section('step').
    Zmienne: $step, $steps (numer => nazwa), $stepTitle, $wizard (sesja „property_wizard”),
    opcjonalnie $reachableStep, $wizardAction (adres formularza), $wizardBackUrl (link „Wstecz”).
--}}
@extends('layouts.host')

@section('title', ($stepTitle ?? 'Kreator oferty'))
@section('route', 'add-property')

@section('panel')
    @php
        $wizardStep = (int) ($step ?? 1);
        $wizardSteps = $steps ?? \App\Http\Controllers\PropertyWizardController::STEPS;
        $wizardTotal = count($wizardSteps);
        $wizardProgress = (int) round($wizardStep / max(1, $wizardTotal) * 100);
        $wizardReachable = (int) ($reachableStep ?? $wizardStep);
        $wizardData = $wizard ?? session(\App\Http\Controllers\PropertyWizardController::SESSION_KEY, []);
        $isEdit = filled($wizardData['hotel_id'] ?? null);
        $hasFinishSteps = Route::has('manage.wizard.finish.step');
        $formAction = $wizardAction ?? route('manage.wizard.save', ['step' => min($wizardStep, 3)]);
        $stepUrl = function (int $number) use ($wizardReachable, $hasFinishSteps) {
            if ($number <= 3) {
                return $number <= $wizardReachable ? route('manage.wizard.step', ['step' => $number]) : null;
            }

            return $hasFinishSteps && $wizardReachable > 3 ? route('manage.wizard.finish.step', $number) : null;
        };
    @endphp

    <div class="wizard">
        <aside class="wizard-steps">
            <a class="back-link" href="{{ route('manage.hotels.index') }}">
                <x-ui.icon name="left" :size="16" />
                Panel gospodarza
            </a>
            <h1>{{ $isEdit ? 'Edytuj obiekt' : 'Dodaj swój obiekt' }}</h1>
            <p class="muted">
                {{ $isEdit ? ($wizardData['name'] ?? '') : 'Zajmie Ci to ok. 5 minut. Postęp zapisujemy po każdym kroku.' }}
            </p>
            <ol>
                @foreach ($wizardSteps as $number => $label)
                    @php
                        $url = $number === $wizardStep ? null : $stepUrl($number);
                        $isDone = $number < $wizardStep;
                    @endphp
                    <li @class(['current' => $number === $wizardStep, 'done' => $isDone])>
                        <button type="button"
                                @if ($url) data-wizard-href="{{ $url }}" @elseif ($number !== $wizardStep) disabled @endif
                                @if ($number === $wizardStep) aria-current="step" @endif>
                            <span>
                                @if ($isDone)
                                    <x-ui.icon name="check" :size="13" />
                                @else
                                    {{ $number }}
                                @endif
                            </span>
                            {{ $label }}
                        </button>
                    </li>
                @endforeach
            </ol>
            <div class="wizard-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $wizardProgress }}">
                <i style="width: {{ $wizardProgress }}%"></i>
            </div>
        </aside>

        <form method="POST" action="{{ $formAction }}" class="wizard-body" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="wizard-card">
                <p class="eyebrow">Krok {{ $wizardStep }} z {{ $wizardTotal }}</p>
                <h2>{{ $stepTitle ?? '' }}</h2>

                @yield('step')

                @if ($errors->any())
                    <div class="form-errors" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>
                                <x-ui.icon name="alert" :size="14" />
                                {{ $error }}
                            </p>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="wizard-footer">
                @hasSection('wizard-footer')
                    @yield('wizard-footer')
                @else
                    <button type="submit" name="direction" value="exit" class="ghost-button" formnovalidate>
                        Zapisz i wyjdź
                    </button>
                    <div>
                        @if ($wizardStep > 1)
                            @isset($wizardBackUrl)
                                <a href="{{ $wizardBackUrl }}" class="ghost-button">
                                    <x-ui.icon name="left" :size="16" />
                                    Wstecz
                                </a>
                            @else
                                <button type="submit" name="direction" value="back" class="ghost-button" formnovalidate>
                                    <x-ui.icon name="left" :size="16" />
                                    Wstecz
                                </button>
                            @endisset
                        @endif
                        <button type="submit" name="direction" value="next" class="primary-button">
                            Dalej
                            <x-ui.icon name="arrowRight" :size="16" />
                        </button>
                    </div>
                @endif
            </div>
        </form>
    </div>
@endsection

@pushOnce('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Nawigacja po krokach z paska bocznego
            document.querySelectorAll('[data-wizard-href]').forEach(function (button) {
                button.addEventListener('click', function () {
                    window.location.href = button.dataset.wizardHref;
                });
            });

            // Liczniki (goście, sypialnie, łazienki)
            document.querySelectorAll('[data-counter]').forEach(function (row) {
                const input = row.querySelector('input[type="number"]');
                const minus = row.querySelector('[data-counter-step="-1"]');
                const plus = row.querySelector('[data-counter-step="1"]');

                if (!input) {
                    return;
                }

                function refresh() {
                    const value = parseInt(input.value || '0', 10);
                    if (minus) minus.disabled = value <= parseInt(input.min || '0', 10);
                    if (plus) plus.disabled = input.max !== '' && value >= parseInt(input.max, 10);
                }

                row.querySelectorAll('[data-counter-step]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        const step = parseInt(button.dataset.counterStep, 10);
                        let value = (parseInt(input.value || '0', 10) || 0) + step;
                        if (input.min !== '') value = Math.max(parseInt(input.min, 10), value);
                        if (input.max !== '') value = Math.min(parseInt(input.max, 10), value);
                        input.value = value;
                        refresh();
                    });
                });

                input.addEventListener('input', refresh);
                refresh();
            });

            // Udogodnienia: pole ceny aktywne tylko dla zaznaczonych
            document.querySelectorAll('[data-amenity-option]').forEach(function (option) {
                const checkbox = option.querySelector('input[type="checkbox"]');
                const price = option.querySelector('input[type="number"]');

                if (!checkbox || !price) {
                    return;
                }

                function refresh() {
                    price.disabled = !checkbox.checked;
                }

                checkbox.addEventListener('change', refresh);
                refresh();
            });
        });
    </script>
@endPushOnce
