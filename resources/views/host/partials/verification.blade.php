{{-- T85 – wniosek o weryfikację gospodarza (osoba prywatna / firma z NIP), akceptuje Super Admin --}}
@php
    use App\Models\HostVerification;

    $isPending = $verification?->isPending() ?? false;
    $isRejected = $verification?->isRejected() ?? false;
    $selectedType = old('type', $verification?->type ?? HostVerification::TYPE_PRIVATE);
    $prefill = fn (string $field) => old($field, $isRejected ? $verification?->{$field} : null);
@endphp

<section class="verify-box" id="weryfikacja">
    <div class="verify-head">
        <span class="menu-icon"><x-ui.icon name="shield" :size="18" /></span>
        <div>
            <h2>Weryfikacja gospodarza</h2>
            <p class="muted">Obiekty mogą dodawać tylko zweryfikowani gospodarze. Wniosek sprawdza Super Admin.</p>
        </div>
    </div>

    <div class="verify-compare">
        <div>
            <strong>Osoba prywatna</strong>
            <ul>
                <li>do {{ $privateLimit }} obiektów</li>
                <li>dom, apartament, pokój</li>
                <li>bez możliwości dodania hotelu</li>
            </ul>
        </div>
        <div>
            <strong>Firma (NIP)</strong>
            <ul>
                <li>bez limitu obiektów</li>
                <li>wszystkie typy, także hotel i pensjonat</li>
                <li>wymaga NIP i danych firmy</li>
            </ul>
        </div>
    </div>

    @if ($isPending)
        <div class="verify-status pending">
            <x-ui.icon name="clock" :size="18" />
            <div>
                <strong>Wniosek czeka na weryfikację</strong>
                <p>
                    {{ $verification->typeLabel() }}: {{ $verification->company_name ?: $verification->full_name }}
                    @if ($verification->nip) · NIP {{ $verification->formattedNip() }} @endif
                    · wysłany {{ $verification->created_at?->format('d.m.Y H:i') }}.
                    O decyzji powiadomimy Cię w aplikacji (dzwonek w nagłówku).
                </p>
            </div>
        </div>
    @else
        @if ($isRejected)
            <div class="verify-status rejected">
                <x-ui.icon name="alert" :size="18" />
                <div>
                    <strong>Poprzedni wniosek został odrzucony</strong>
                    <p>Powód: {{ $verification->rejection_reason }}. Popraw dane i wyślij wniosek ponownie.</p>
                </div>
            </div>
        @endif

        @guest
            <p class="muted">
                <a href="{{ route('login') }}" class="text-link">Zaloguj się</a>, aby wysłać wniosek.
            </p>
        @else
            <form method="POST" action="{{ route('host-verification.store') }}" class="verify-form" data-verify-form>
                @csrf

                <div class="verify-types" role="radiogroup" aria-label="Typ gospodarza">
                    <label @class(['selected' => $selectedType === HostVerification::TYPE_PRIVATE])>
                        <input type="radio" name="type" value="{{ HostVerification::TYPE_PRIVATE }}" @checked($selectedType === HostVerification::TYPE_PRIVATE)>
                        <x-ui.icon name="user" :size="18" />
                        <span><strong>Osoba prywatna</strong><small>Nie mam firmy</small></span>
                    </label>
                    <label @class(['selected' => $selectedType === HostVerification::TYPE_COMPANY])>
                        <input type="radio" name="type" value="{{ HostVerification::TYPE_COMPANY }}" @checked($selectedType === HostVerification::TYPE_COMPANY)>
                        <x-ui.icon name="building" :size="18" />
                        <span><strong>Firma</strong><small>Mam NIP</small></span>
                    </label>
                </div>
                @error('type') <small class="verify-error">{{ $message }}</small> @enderror

                <div class="verify-grid" data-company-fields @if ($selectedType !== HostVerification::TYPE_COMPANY) hidden @endif>
                    <x-ui.field label="Nazwa firmy" name="company_name" :value="$prefill('company_name')" required span2 />
                    <x-ui.field label="NIP" name="nip" :value="$prefill('nip')" placeholder="np. 526-000-12-46" required />
                    <x-ui.field label="REGON (opcjonalnie)" name="regon" :value="$prefill('regon')" placeholder="9 lub 14 cyfr" />
                </div>

                <div class="verify-grid">
                    <x-ui.field label="Imię i nazwisko" name="full_name"
                                :value="old('full_name', $isRejected ? $verification?->full_name : trim((auth()->user()->name ?? '').' '.(auth()->user()->last_name ?? '')))"
                                required span2 />
                    <x-ui.field label="Telefon" name="phone" :value="$prefill('phone')" placeholder="+48 600 100 200" required />
                    <x-ui.field label="Ulica i numer" name="street" :value="$prefill('street')" required />
                    <x-ui.field label="Kod pocztowy" name="postal_code" :value="$prefill('postal_code')" placeholder="00-000" required />
                    <x-ui.field label="Miejscowość" name="city" :value="$prefill('city')" required />
                </div>

                <label class="verify-statement">
                    <input type="checkbox" name="statement" value="1" @checked(old('statement'))>
                    <span>Oświadczam, że podane dane są prawdziwe, a obiekty, które dodam, mogę legalnie wynajmować.</span>
                </label>
                @error('statement') <small class="verify-error">{{ $message }}</small> @enderror

                <x-ui.button type="submit" icon="shield">Wyślij wniosek do weryfikacji</x-ui.button>
            </form>
        @endguest
    @endif
</section>

@once
    @push('scripts')
        <script>
            document.querySelectorAll('[data-verify-form]').forEach(form => {
                const company = form.querySelector('[data-company-fields]');
                const sync = () => {
                    const type = form.querySelector('input[name="type"]:checked')?.value;
                    form.querySelectorAll('.verify-types label').forEach(label => {
                        label.classList.toggle('selected', label.querySelector('input').checked);
                    });
                    if (company) {
                        company.hidden = type !== 'company';
                        company.querySelectorAll('input').forEach(input => {
                            input.disabled = type !== 'company';
                        });
                    }
                };
                form.addEventListener('change', sync);
                sync();
            });
        </script>
    @endpush
@endonce
