{{--
    Przycisk „Usuń” z potwierdzeniem (T87: okno Nestly zamiast okna Bootstrapa,
    które w nowym wyglądzie rozjeżdżało tabelę).
    Parametry: $modalId, $title, $message, $action, opcjonalnie $buttonLabel.
--}}
<button type="button" class="btn btn-sm btn-outline-danger" data-modal-open="{{ $modalId }}">
    {{ $buttonLabel ?? 'Usuń' }}
</button>

<x-ui.modal :id="$modalId" :title="$title" size="sm">
    <p class="modal-text">{{ $message }}</p>
    <x-slot:actions>
        <x-ui.button type="button" variant="ghost" data-modal-close>Anuluj</x-ui.button>
        <form action="{{ $action }}" method="POST">
            @csrf
            @method('DELETE')
            <x-ui.button type="submit" variant="danger">Tak, usuń</x-ui.button>
        </form>
    </x-slot:actions>
</x-ui.modal>
