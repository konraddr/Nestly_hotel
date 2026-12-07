{{-- Komunikaty toast – wzór Toasts z design/makieta/src/App.tsx (T42) --}}
@php
    $toasts = [];

    if (session('success')) {
        $toasts[] = ['tone' => 'success', 'text' => session('success'), 'icon' => 'check'];
    }

    if (session('status')) {
        $toasts[] = ['tone' => 'info', 'text' => session('status'), 'icon' => 'info'];
    }

    if (session('error')) {
        $toasts[] = ['tone' => 'error', 'text' => session('error'), 'icon' => 'alert'];
    }

    if (isset($errors) && $errors->any()) {
        $toasts[] = ['tone' => 'error', 'text' => 'Popraw zaznaczone pola', 'icon' => 'alert'];
    }
@endphp

@if (count($toasts))
    <div class="toasts" aria-live="polite">
        @foreach ($toasts as $toast)
            <div class="toast {{ $toast['tone'] }}" data-toast role="status">
                <x-ui.icon :name="$toast['icon']" :size="16" />
                {{ $toast['text'] }}
            </div>
        @endforeach
    </div>

    @once
        @push('scripts')
            <script>
                setTimeout(() => document.querySelectorAll('[data-toast]').forEach((t) => t.remove()), 4000);
            </script>
        @endpush
    @endonce
@endif
