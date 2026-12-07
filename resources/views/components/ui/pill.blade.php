@props([
    'color' => 'gray', // green | amber | red | blue | gray
])
<span {{ $attributes->merge(['class' => 'pill '.$color]) }}>
    {{ $slot }}
</span>
