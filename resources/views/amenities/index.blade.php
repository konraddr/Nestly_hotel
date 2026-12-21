@extends('layouts.host')

@section('title', 'Udogodnienia')
@section('route', 'host')

@section('panel')
    <x-ui.page-title eyebrow="Super Admin" title="Katalog udogodnień"
                     text="Ogólna lista udogodnień z ikonami. Cenę ustawia gospodarz przy przypisaniu do obiektu lub pokoju.">
        <x-slot:actions>
            <x-ui.button :href="route('manage.amenities.create')" icon="plus">Dodaj udogodnienie</x-ui.button>
        </x-slot:actions>
    </x-ui.page-title>

    <x-ui.panel>
        @if ($amenities->isEmpty())
            <x-ui.empty icon="sparkles" title="Brak udogodnień w katalogu" text="Dodaj pierwsze udogodnienie, aby gospodarze mogli je wybierać." />
        @else
            <div class="table amenities-table">
                <div class="table-row head">
                    <span>Udogodnienie</span>
                    <span>Obiekty</span>
                    <span></span>
                </div>
                @foreach ($amenities as $amenity)
                    <div class="table-row">
                        <span class="amenity-name">
                            <span class="amenity-icon"><x-ui.icon :name="$amenity->iconName()" :size="18" /></span>
                            <strong>{{ $amenity->name }}</strong>
                        </span>
                        <span>
                            {{ $amenity->hotels_count }}
                            <small>{{ $amenity->hotels_count === 1 ? 'obiekt' : 'obiektów' }}</small>
                        </span>
                        <span class="amenity-actions">
                            <x-ui.button variant="ghost" size="small" icon="edit" :href="route('manage.amenities.edit', $amenity)">Edytuj</x-ui.button>
                            @if ($amenity->hotels_count === 0)
                                <x-ui.button variant="ghost" size="small" icon="trash" data-modal-open="deleteAmenity{{ $amenity->id }}">Usuń</x-ui.button>
                            @else
                                <span class="muted small" title="Udogodnienie jest przypisane do obiektów">w użyciu</span>
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.panel>

    {{-- okna potwierdzenia poza tabelą --}}
    @foreach ($amenities->where('hotels_count', 0) as $amenity)
        <x-ui.modal :id="'deleteAmenity'.$amenity->id" title="Usuń udogodnienie" size="sm">
            <p class="modal-text">Czy na pewno chcesz usunąć udogodnienie „{{ $amenity->name }}”? Nie jest przypisane do żadnego obiektu.</p>
            <x-slot:actions>
                <x-ui.button type="button" variant="ghost" data-modal-close>Anuluj</x-ui.button>
                <form action="{{ route('manage.amenities.destroy', $amenity) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger">Tak, usuń</x-ui.button>
                </form>
            </x-slot:actions>
        </x-ui.modal>
    @endforeach
@endsection
