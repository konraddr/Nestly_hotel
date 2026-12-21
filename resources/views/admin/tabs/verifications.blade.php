{{-- T85 – wnioski o weryfikację gospodarza; dane: App\Admin\Tabs\VerificationsTab --}}
@php
    use App\Models\HostVerification;
    use App\Rules\Nip;

    $status = $data['status'];
    $counts = $data['counts'];
@endphp

<section class="panel">
    <div class="panel-head">
        <div class="segmented small">
            @foreach ([
                HostVerification::STATUS_PENDING => 'Do weryfikacji',
                HostVerification::STATUS_APPROVED => 'Zweryfikowani',
                HostVerification::STATUS_REJECTED => 'Odrzuceni',
            ] as $value => $label)
                <a href="{{ route('manage.admin.index', ['tab' => 'verifications', 'status' => $value]) }}"
                   class="{{ $status === $value ? 'current' : '' }}">
                    {{ $label }} ({{ $counts[$value] ?? 0 }})
                </a>
            @endforeach
        </div>
        <span class="muted small">Osoba prywatna: do {{ HostVerification::PRIVATE_LIMIT }} obiektów, bez hoteli · Firma: bez ograniczeń</span>
    </div>

    @if ($data['verifications']->isEmpty())
        <x-ui.empty icon="shield"
                    :title="$status === HostVerification::STATUS_PENDING ? 'Brak wniosków do weryfikacji' : 'Brak wniosków w tym statusie'"
                    :text="$status === HostVerification::STATUS_PENDING ? 'Nowe wnioski z „Zostań gospodarzem” pojawią się tutaj.' : null" />
    @else
        <div class="verify-list">
            @foreach ($data['verifications'] as $item)
                <article class="verify-item">
                    <div>
                        <x-ui.pill :color="$item->isCompany() ? 'blue' : 'gray'"><i></i>{{ $item->typeLabel() }}</x-ui.pill>
                        <h3 style="margin-top:8px">{{ $item->company_name ?: $item->full_name }}</h3>
                        <span class="muted small">
                            Konto: {{ $item->user?->email ?? 'usunięte' }} · wysłano {{ $item->created_at?->format('d.m.Y H:i') }}
                        </span>
                        <dl>
                            @if ($item->isCompany())
                                <dt>NIP</dt>
                                <dd>
                                    {{ $item->formattedNip() }}
                                    @if (Nip::isValid($item->nip))
                                        <span class="nip-check ok">✓ suma kontrolna poprawna</span>
                                    @else
                                        <span class="nip-check bad">✗ błędny NIP</span>
                                    @endif
                                </dd>
                                @if ($item->regon)
                                    <dt>REGON</dt><dd>{{ $item->regon }}</dd>
                                @endif
                                <dt>Osoba</dt><dd>{{ $item->full_name }}</dd>
                            @endif
                            <dt>Telefon</dt><dd>{{ $item->phone }}</dd>
                            <dt>Adres</dt><dd>{{ $item->street }}, {{ $item->postal_code }} {{ $item->city }}</dd>
                            @if (! $item->isPending())
                                <dt>Decyzja</dt>
                                <dd>{{ $item->statusLabel() }} · {{ $item->reviewed_at?->format('d.m.Y H:i') }} · {{ $item->reviewer?->email }}</dd>
                            @endif
                            @if ($item->isRejected())
                                <dt>Powód</dt><dd>{{ $item->rejection_reason }}</dd>
                            @endif
                        </dl>
                    </div>

                    @if ($item->isPending())
                        <div class="verify-actions">
                            <form method="POST" action="{{ route('manage.admin.verifications.approve', $item) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" icon="check">Zatwierdź</x-ui.button>
                            </form>
                            <form method="POST" action="{{ route('manage.admin.verifications.reject', $item) }}">
                                @csrf
                                @method('PATCH')
                                <textarea name="reason" maxlength="500" placeholder="Powód odrzucenia (zobaczy go użytkownik)" required minlength="5"></textarea>
                                <x-ui.button type="submit" variant="ghost">Odrzuć</x-ui.button>
                            </form>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</section>
