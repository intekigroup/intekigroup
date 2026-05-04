@props(['name' => 'home'])

@php
    $icons = [
        'home'      => '<path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'users'     => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><circle cx="17" cy="9" r="3"/><path d="M22 21a5 5 0 0 0-7-4.6"/>',
        'spark'     => '<path d="M12 2v4M12 18v4M2 12h4M18 12h4M5 5l3 3M16 16l3 3M19 5l-3 3M8 16l-3 3"/>',
        'doc'       => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h6"/>',
        'receipt'   => '<path d="M5 3v18l3-2 3 2 3-2 3 2 3-2V3z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'cash'      => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 10v4M18 10v4"/>',
        'wallet'    => '<path d="M3 7a2 2 0 0 1 2-2h14v4H5a2 2 0 0 1-2-2Z"/><path d="M3 7v10a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1V9H5"/><circle cx="17" cy="14" r="1.5"/>',
        'kanban'    => '<rect x="3" y="3" width="6" height="14" rx="1"/><rect x="11" y="3" width="6" height="9" rx="1"/><rect x="19" y="3" width="2" height="6" rx="1"/>',
        'printer'   => '<rect x="6" y="3" width="12" height="6" rx="1"/><path d="M6 18h12v3H6z"/><rect x="3" y="9" width="18" height="9" rx="2"/><circle cx="17" cy="13" r="1"/>',
        'envelope'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 7 9-7"/>',
        'repeat'    => '<path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>',
        'video'     => '<rect x="3" y="6" width="14" height="12" rx="2"/><path d="m17 10 5-3v10l-5-3z"/>',
        'badge'     => '<path d="M12 2 4 6v6c0 5 3.5 8.5 8 10 4.5-1.5 8-5 8-10V6z"/>',
        'banknote'  => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 10v4M18 10v4"/>',
        'clipboard' => '<rect x="6" y="4" width="12" height="18" rx="2"/><path d="M9 4V2h6v2M9 12h6M9 16h6"/>',
        'bolt'      => '<path d="M13 2 3 14h7l-1 8 11-12h-7z"/>',
        'chart'     => '<path d="M3 21V3"/><path d="M3 21h18"/><rect x="6" y="13" width="3" height="6"/><rect x="11" y="9" width="3" height="10"/><rect x="16" y="5" width="3" height="14"/>',
        'cog'       => '<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1.2l2-1.6-2-3.4-2.4.8a7 7 0 0 0-2.1-1.2L14 3h-4l-.4 2.4a7 7 0 0 0-2.1 1.2l-2.4-.8-2 3.4 2 1.6A7 7 0 0 0 5 12c0 .4 0 .8.1 1.2l-2 1.6 2 3.4 2.4-.8c.6.5 1.3.9 2.1 1.2L10 21h4l.4-2.4c.8-.3 1.5-.7 2.1-1.2l2.4.8 2-3.4-2-1.6c.1-.4.1-.8.1-1.2Z"/>',
        'bell'      => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9Z"/><path d="M10 21a2 2 0 0 0 4 0"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    ];
    $svg = $icons[$name] ?? $icons['home'];
@endphp

<svg {{ $attributes->merge(['class' => 'w-5 h-5']) }}
     viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    {!! $svg !!}
</svg>
