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

    // T88: konkretna informacja, co jest nie tak (zamiast samego „Popraw zaznaczone pola”)
    if (isset($errors) && $errors->any()) {
        $allErrors = collect($errors->all())->unique()->values();
        $text = $allErrors->count() === 1
            ? $allErrors->first()
            : 'Popraw dane w formularzu: '.$allErrors->first().($allErrors->count() > 1 ? ' (i jeszcze '.($allErrors->count() - 1).' '.($allErrors->count() - 1 === 1 ? 'pole' : 'pól').')' : '');
        $toasts[] = ['tone' => 'error', 'text' => $text, 'icon' => 'alert'];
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
                setTimeout(() => document.querySelectorAll('[data-toast]:not(.error)').forEach((t) => t.remove()), 4000);
                setTimeout(() => document.querySelectorAll('[data-toast].error').forEach((t) => t.remove()), 9000);
            </script>
        @endpush
    @endonce
@endif
