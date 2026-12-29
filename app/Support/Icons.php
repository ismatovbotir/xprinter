<?php

namespace App\Support;

/** Built-in line icons for categories and parameters: 24×24, drawn with the current text color. */
class Icons
{
    /** key => [name for the admin panel, SVG content] */
    public const ALL = [
        'printer' => ['Printer', '<path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v7H6z"/>'],
        'receipt' => ['Chek', '<path d="M5 2v20l2.5-2 2.3 2 2.2-2 2.2 2 2.3-2 2.5 2V2l-2.5 2-2.3-2L12 4 9.8 2 7.5 4z"/><path d="M9 9h6M9 13h6"/>'],
        'label' => ['Etiketka', '<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z"/><circle cx="7.5" cy="7.5" r="1"/>'],
        'barcode' => ['Shtrix-kod', '<path d="M3 5v14M7 5v14M11 5v14M15 5v14M18 5v14M21 5v14"/>'],
        'roll' => ['Rulon', '<circle cx="9" cy="11" r="7"/><circle cx="9" cy="11" r="2.5"/><path d="M9 18h12v3H13"/>'],
        'linerless' => ['Tagliksiz', '<path d="M4 4h16v10l-6 6H4z"/><path d="M14 20v-6h6"/><path d="M8 9h8M8 13h3"/>'],
        'wristband' => ['Bilakuzuk', '<ellipse cx="12" cy="12" rx="9" ry="6"/><ellipse cx="12" cy="12" rx="5.5" ry="3"/><path d="M10 15v3M14 15v3"/>'],
        'rfid' => ['RFID', '<path d="M6 8.3a7 7 0 0 1 0 7.4M9.5 6.2a11 11 0 0 1 0 11.6M13 4.1a15 15 0 0 1 0 15.8M16.4 2a19 19 0 0 1 0 20"/>'],
        'cloud' => ['Bulut', '<path d="M17.5 19H9a7 7 0 1 1 6.7-9h1.8a4.5 4.5 0 1 1 0 9z"/>'],
        'kiosk' => ['Kiosk', '<rect x="5" y="2" width="14" height="13" rx="2"/><path d="M12 15v7M8 22h8M9 11h6"/>'],
        'mobile' => ['Mobil', '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/>'],
        'matrix' => ['Matritsali', '<circle cx="5" cy="5" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="19" cy="5" r="1"/><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="19" r="1"/><circle cx="12" cy="19" r="1"/><circle cx="19" cy="19" r="1"/>'],
        'home' => ['Uy uchun', '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22v-9h6v9"/>'],
        'truck' => ['Yetkazish', '<path d="M2 5h12v12H2zM14 9h4l4 4v4h-8z"/><circle cx="6.5" cy="18.5" r="2"/><circle cx="17.5" cy="18.5" r="2"/>'],
        'factory' => ['Sanoat', '<path d="M2 21V9l6 4V9l6 4V3h6a2 2 0 0 1 2 2v16z"/><path d="M7 17h1M12 17h1M17 17h1"/>'],
        'scan' => ['Skaner', '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 12h10"/>'],
        'box' => ['Quti', '<path d="m21 8-9-5-9 5v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>'],
        'kitchen' => ['Oshxona', '<path d="M6 14a4 4 0 0 1-1-7.900A5 5 0 0 1 12 3a5 5 0 0 1 7 3.100A4 4 0 0 1 18 14v7H6z"/><path d="M6 17h12"/>'],
        'tools' => ['Ehtiyot qism', '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.8-3.8a6 6 0 0 1-7.9 7.9l-6.9 6.9a2.1 2.1 0 0 1-3-3l6.9-6.9a6 6 0 0 1 7.9-7.9z"/>'],
        'cutter' => ['Kesgich', '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.1 15.9M14.5 14.5 20 20M8.1 8.1 12 12"/>'],
        'peeler' => ['Ajratgich', '<path d="M3 17h10l8-8"/><path d="M3 21h12"/><path d="M8 13V5h6l3 3"/>'],
        'heat' => ['Termogolovka', '<path d="M4 4h16v7H4z"/><path d="M7 15c-1 1.5 1 2.5 0 5M12 15c-1 1.5 1 2.5 0 5M17 15c-1 1.5 1 2.5 0 5"/>'],
        'roller' => ['Val', '<rect x="5" y="8" width="14" height="8" rx="2"/><path d="M1 12h4M19 12h4M9 8v8M15 8v8"/>'],
        'chip' => ['Plata', '<rect x="5" y="5" width="14" height="14" rx="2"/><path d="M9 9h6v6H9zM9 1v4M15 1v4M9 19v4M15 19v4M19 9h4M19 15h4M1 9h4M1 15h4"/>'],
        'power' => ['Quvvat', '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>'],
        'width' => ['Kenglik', '<path d="M3 5v14M21 5v14M7 12h10M10 9l-3 3 3 3M14 9l3 3-3 3"/>'],
        'speed' => ['Tezlik', '<path d="M4.9 19a10 10 0 1 1 14.2 0"/><path d="m12 14 4-5"/><circle cx="12" cy="14" r="1.5"/>'],
        'resolution' => ['Tiniqlik', '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/>'],
        'plug' => ['Interfeys', '<path d="M9 2v6M15 2v6M6 8h12v4a6 6 0 0 1-12 0zM12 18v4"/>'],
        'wifi' => ['Simsiz', '<path d="M2 8.8a15 15 0 0 1 20 0M5 12.9a10 10 0 0 1 14 0M8.5 16.4a5 5 0 0 1 7 0"/><circle cx="12" cy="20" r="1"/>'],
        'color' => ['Rang', '<path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5S12.500 5 12 2.500C11.500 5 10 7.900 8 9.500S5 13 5 15a7 7 0 0 0 7 7z"/>'],
        'battery' => ['Batareya', '<rect x="2" y="7" width="16" height="10" rx="2"/><path d="M22 11v2M6 11v2M10 11v2"/>'],
        'weight' => ['Vazn', '<circle cx="12" cy="5" r="3"/><path d="M6.500 8h11a2 2 0 0 1 1.900 1.500l2.500 10a2 2 0 0 1-1.900 2.500H4a2 2 0 0 1-1.900-2.500l2.500-10A2 2 0 0 1 6.500 8z"/>'],
        'memory' => ['Xotira', '<path d="M4 6h16v10H4zM7 16v3M12 16v3M17 16v3M8 9v3M12 9v3M16 9v3"/>'],
        'shield' => ['Himoya', '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>'],
        'monitor' => ['Kompyuter', '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>'],
        'shop' => ["Do'kon", '<path d="M3 9l1.500-5h15L21 9M3 9v11h18V9M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M9 20v-6h6v6"/>'],
        'qr' => ['QR-kod', '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM18 14h2M14 18v2"/>'],
        'code' => ['Buyruqlar', '<path d="m8 7-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/>'],
        'star' => ['Yulduz', '<path d="m12 2 3.100 6.300 6.900 1-5 4.900 1.200 6.900L12 17.800l-6.200 3.300L7 14.200l-5-4.900 6.900-1z"/>'],
    ];

    public static function svg(?string $key): ?string
    {
        return self::ALL[$key][1] ?? null;
    }
}
