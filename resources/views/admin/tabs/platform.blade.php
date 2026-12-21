{{-- T91: ustawienia platformy mają własny ekran (prowizja, minimalna cena, moderacja, baner) --}}
<x-ui.panel title="Ustawienia platformy" text="Prowizja, minimalna cena za noc, moderacja nowych ofert i baner serwisowy.">
    <x-ui.button :href="route('manage.platform.edit')" icon="settings">Otwórz ustawienia platformy</x-ui.button>
</x-ui.panel>
