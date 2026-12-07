{{-- Ikony Nestly – przepisane z design/makieta/src/icons.tsx (T42) --}}
@props(['name', 'size' => 18, 'stroke' => 1.7])
<svg {{ $attributes->merge(['class' => 'icon']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24"
     fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('logo')
            <path d="M12 3c-3 4.5-7 8-7 12a7 7 0 0 0 14 0c0-4-4-7.5-7-12Zm0 9a3 3 0 1 1 0 6 3 3 0 0 1 0-6Z" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('chat')
            <path d="M21 12a8 8 0 0 1-11.8 7L4 20.5 5.5 16A8 8 0 1 1 21 12Z" />
            <path d="M8.5 12h.01M12 12h.01M15.5 12h.01" />
            @break
        @case('bell')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
            <path d="M10 21h4" />
            @break
        @case('search')
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-4-4" />
            @break
        @case('pin')
            <path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12Z" />
            <circle cx="12" cy="10" r="2.5" />
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="3" />
            <path d="M8 3v4m8-4v4M3 10h18" />
            @break
        @case('users')
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.8M16 3.2a4 4 0 0 1 0 7.6" />
            @break
        @case('sparkles')
            <path d="m12 3 .9 2.4a5 5 0 0 0 3 3l2.4.9-2.4.9a5 5 0 0 0-3 3L12 15.6l-.9-2.4a5 5 0 0 0-3-3L5.7 9.3l2.4-.9a5 5 0 0 0 3-3L12 3Z" />
            <path d="m19 15 .5 1.3a2.5 2.5 0 0 0 1.2 1.2L22 18l-1.3.5a2.5 2.5 0 0 0-1.2 1.2L19 21l-.5-1.3a2.5 2.5 0 0 0-1.2-1.2L16 18l1.3-.5a2.5 2.5 0 0 0 1.2-1.2L19 15Z" />
            @break
        @case('sliders')
            <path d="M4 7h9m4 0h3M4 17h3m4 0h9" />
            <circle cx="15" cy="7" r="2" />
            <circle cx="9" cy="17" r="2" />
            @break
        @case('wifi')
            <path d="M2 8.8a15 15 0 0 1 20 0M5 12.6a10 10 0 0 1 14 0M8.5 16.3a5 5 0 0 1 7 0" />
            <path d="M12 20h.01" />
            @break
        @case('pool')
            <path d="M2 19c2 0 2-1.5 4-1.5S8 19 10 19s2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5M8 15V5a2 2 0 0 1 4 0M16 15V5a2 2 0 0 0-4 0M8 9h8M8 13h8" />
            @break
        @case('parking')
            <rect x="3" y="3" width="18" height="18" rx="4" />
            <path d="M9 17V7h4a3 3 0 0 1 0 6H9" />
            @break
        @case('snow')
            <path d="M12 2v20M4.9 6l14.2 12M19.1 6 4.9 18M8 4l4 3 4-3M8 20l4-3 4 3" />
            @break
        @case('coffee')
            <path d="M4 8h12v5a6 6 0 0 1-6 6H8a4 4 0 0 1-4-4V8ZM16 10h1a3 3 0 0 1 0 6h-2M8 2v3m4-3v3" />
            @break
        @case('star')
            <path d="m12 3 2.7 5.6 6.2.9-4.5 4.4 1 6.1-5.4-2.9L6.6 20l1-6.1-4.5-4.4 6.2-.9L12 3Z" />
            @break
        @case('heart')
            <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z" />
            @break
        @case('chevron')
            <path d="m6 9 6 6 6-6" />
            @break
        @case('left')
            <path d="m15 18-6-6 6-6" />
            @break
        @case('right')
            <path d="m9 18 6-6-6-6" />
            @break
        @case('shield')
            <path d="M12 22s8-3.5 8-10V5l-8-3-8 3v7c0 6.5 8 10 8 10Z" />
            <path d="m8.5 12 2.2 2.2 4.8-5" />
            @break
        @case('crown')
            <path d="m3 8 4.5 4L12 5l4.5 7L21 8l-2 11H5L3 8Z" />
            @break
        @case('suitcase')
            <rect x="3" y="7" width="18" height="13" rx="3" />
            <path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18" />
            @break
        @case('home')
            <path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-9Z" />
            <path d="M9 21v-7h6v7" />
            @break
        @case('inbox')
            <path d="M22 12h-6l-2 3h-4l-2-3H2" />
            <path d="M5.5 5h13L22 12v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-6l3.5-7Z" />
            @break
        @case('flag')
            <path d="M4 22V4M4 4h13l-2 4 2 4H4" />
            @break
        @case('card')
            <rect x="2" y="5" width="20" height="14" rx="3" />
            <path d="M2 10h20M6 15h4" />
            @break
        @case('settings')
            <circle cx="12" cy="12" r="3" />
            <path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 0 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 0 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 0 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 0 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z" />
            @break
        @case('logout')
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" />
            @break
        @case('map')
            <path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z" />
            <path d="M9 3v15m6-12v15" />
            @break
        @case('list')
            <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
            @break
        @case('minus')
            <path d="M5 12h14" />
            @break
        @case('locate')
            <circle cx="12" cy="12" r="3" />
            <path d="M12 2v3m0 14v3M2 12h3m14 0h3" />
            <circle cx="12" cy="12" r="7" />
            @break
        @case('close')
            <path d="m6 6 12 12M18 6 6 18" />
            @break
        @case('trend')
            <path d="m3 17 6-6 4 4 8-8M15 7h6v6" />
            @break
        @case('check')
            <path d="m5 12 4 4L19 6" />
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
            @break
        @case('upload')
            <path d="M12 16V4m-5 5 5-5 5 5M4 20h16" />
            @break
        @case('trash')
            <path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3" />
            @break
        @case('edit')
            <path d="M12 20h9" />
            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
            @break
        @case('eye')
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
            <circle cx="12" cy="12" r="3" />
            @break
        @case('pause')
            <path d="M9 5v14M15 5v14" />
            @break
        @case('play')
            <path d="m7 4 13 8-13 8V4Z" />
            @break
        @case('download')
            <path d="M12 4v12m-5-5 5 5 5-5M4 20h16" />
            @break
        @case('send')
            <path d="m22 2-7 20-4-9-9-4Z" />
            <path d="M22 2 11 13" />
            @break
        @case('alert')
            <path d="M10.3 3.7 2.6 17a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 3.7a2 2 0 0 0-3.4 0Z" />
            <path d="M12 9v4m0 3h.01" />
            @break
        @case('image')
            <rect x="3" y="3" width="18" height="18" rx="3" />
            <circle cx="9" cy="9" r="2" />
            <path d="m21 15-5-5L5 21" />
            @break
        @case('bed')
            <path d="M3 7v12M21 19v-7a2 2 0 0 0-2-2H7a4 4 0 0 0-4 4v2h18" />
            <path d="M7 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3" />
            @break
        @case('bath')
            <path d="M4 12h17v2a6 6 0 0 1-6 6H9a6 6 0 0 1-6-6v-2h1ZM6 12V5a2 2 0 0 1 4 0M7 20l-1 2m11-2 1 2" />
            @break
        @case('lock')
            <rect x="4" y="11" width="16" height="10" rx="2" />
            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
            @break
        @case('globe')
            <circle cx="12" cy="12" r="9" />
            <path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18" />
            @break
        @case('mail')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="m3 7 9 6 9-6" />
            @break
        @case('phone')
            <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.7 19.7 0 0 1-8.6-3.1 19.4 19.4 0 0 1-6-6A19.7 19.7 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.8a2 2 0 0 1-.4 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" />
            @break
        @case('user')
            <circle cx="12" cy="8" r="4" />
            <path d="M4 21a8 8 0 0 1 16 0" />
            @break
        @case('grid')
            <rect x="3" y="3" width="7" height="7" rx="2" />
            <rect x="14" y="3" width="7" height="7" rx="2" />
            <rect x="3" y="14" width="7" height="7" rx="2" />
            <rect x="14" y="14" width="7" height="7" rx="2" />
            @break
        @case('chart')
            <path d="M4 19V9m6 10V5m6 14v-7m5 7H2" />
            @break
        @case('building')
            <path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h2a2 2 0 0 1 2 2v10M2 21h20" />
            <path d="M8 7h4M8 11h4M8 15h4" />
            @break
        @case('door')
            <path d="M5 21V4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v17M3 21h18" />
            <path d="M15 12h.01" />
            @break
        @case('compass')
            <circle cx="12" cy="12" r="9" />
            <path d="m15.5 8.5-2 5-5 2 2-5 5-2Z" />
            @break
        @case('wallet')
            <path d="M4 6h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a3 3 0 0 1 3-3h12" />
            <path d="M16 12h5v4h-5a2 2 0 0 1 0-4Z" />
            @break
        @case('receipt')
            <path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2V3Z" />
            <path d="M9 8h6M9 12h6" />
            @break
        @case('zap')
            <path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z" />
            @break
        @case('smartphone')
            <rect x="6" y="2" width="12" height="20" rx="3" />
            <path d="M11 18h2" />
            @break
        @case('info')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5m0-8h.01" />
            @break
        @case('arrowRight')
            <path d="M5 12h14m-6-6 6 6-6 6" />
            @break
        @case('kitchen')
            <path d="M6 3v8a3 3 0 0 0 3 3v7M6 3v5m3-5v5M18 3c-2 0-3 2-3 6s1 5 3 5v7" />
            @break
        @case('paw')
            <circle cx="6" cy="10" r="2" />
            <circle cx="10" cy="6" r="2" />
            <circle cx="14" cy="6" r="2" />
            <circle cx="18" cy="10" r="2" />
            <path d="M12 12c-3 0-5 3-5 5.5 0 1.5 1.5 2.5 3 2l2-.5 2 .5c1.5.5 3-.5 3-2 0-2.5-2-5.5-5-5.5Z" />
            @break
        @case('tv')
            <rect x="2" y="6" width="20" height="13" rx="2" />
            <path d="m8 2 4 4 4-4" />
            @break
        @default
            <circle cx="12" cy="12" r="9" />
    @endswitch
</svg>
