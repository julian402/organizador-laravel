{{--
    Ícono SVG en línea: <x-icono nombre="calendario" />.
    Se dibujan en el propio HTML (sin fuentes ni librerías externas) porque la política CSP de la app
    solo permite recursos propios. aria-hidden: son decorativos, el texto del botón ya dice qué hace.
--}}
@props(['nombre'])

@php
    $trazos = match ($nombre) {
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'check-circulo' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'circulo' => '<circle cx="12" cy="12" r="9"/>',
        'calendario' => '<rect x="3" y="4.5" width="18" height="17" rx="2.5"/><path d="M16 2.5v4M8 2.5v4M3 10h18"/>',
        'lista' => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="m3.5 6 1 1 2-2M3.5 12l1 1 2-2M3.5 18l1 1 2-2"/>',
        'panel' => '<rect x="3" y="3" width="7.5" height="9" rx="1.5"/><rect x="13.5" y="3" width="7.5" height="5" rx="1.5"/><rect x="13.5" y="11" width="7.5" height="10" rx="1.5"/><rect x="3" y="15" width="7.5" height="6" rx="1.5"/>',
        'mas' => '<path d="M12 5v14M5 12h14"/>',
        'lapiz' => '<path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>',
        'papelera' => '<path d="M3 6h18M8 6V4.5A1.5 1.5 0 0 1 9.5 3h5A1.5 1.5 0 0 1 16 4.5V6M5.5 6l1 14a1.5 1.5 0 0 0 1.5 1.4h8a1.5 1.5 0 0 0 1.5-1.4l1-14M10 11v6M14 11v6"/>',
        'buscar' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'reloj' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'alerta' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'salir' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'izquierda' => '<path d="m15 18-6-6 6-6"/>',
        'derecha' => '<path d="m9 18 6-6-6-6"/>',
        'cerrar' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'progreso' => '<circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 1 9 9h-9Z"/>',
        'candado' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        default => '<circle cx="12" cy="12" r="9"/>',
    };
@endphp

<svg {{ $attributes->merge(['class' => 'icono']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $trazos !!}</svg>
