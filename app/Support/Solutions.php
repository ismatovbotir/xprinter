<?php

namespace App\Support;

use App\Models\ParameterValue;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * Solution pages (/solutions/{key}): printers by kind of business. Models come from the "Industry" parameter,
 * whose values carry the key (parameter_values.solution); texts are in lang/{lang}/solutions.php.
 */
class Solutions
{
    /** key => icon, sections of the three tasks (same order as the texts), support articles */
    public const ALL = [
        'shop' => ['icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
            'sections' => ['receipt-printers', 'label-printers', 'mobile-printers'], 'articles' => ['install-windows-driver-receipt-printer', 'set-paper-width-58-80', 'label-printer-calibration']],
        'cafe' => ['icon' => '<path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><path d="M6 1v3M10 1v3M14 1v3"/>',
            'sections' => ['receipt-80mm', 'receipt-printers', 'label-printers'], 'articles' => ['change-printer-ip-address', 'install-windows-driver-receipt-printer', 'faint-or-light-print']],
        'pharmacy' => ['icon' => '<path d="M3 9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9z"/><path d="M8 7a4 4 0 0 1 8 0M12 11v6M9 14h6"/>',
            'sections' => ['receipt-printers', 'label-printers', 'label-2inch'], 'articles' => ['install-windows-driver-label-printer', 'label-printer-calibration', 'install-windows-driver-receipt-printer']],
        'marketplace' => ['icon' => '<path d="m21 8-9-5-9 5v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
            'sections' => ['label-shipping', 'label-4inch', 'label-3inch'], 'articles' => ['install-windows-driver-label-printer', 'label-design-software-for-xprinter', 'labels-skipping-or-misaligned']],
        'medical' => ['icon' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
            'sections' => ['wristband-printers', 'label-printers', 'receipt-printers'], 'articles' => ['install-windows-driver-label-printer', 'label-printer-calibration', 'label-design-software-for-xprinter']],
        'courier' => ['icon' => '<rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 4v4h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
            'sections' => ['label-shipping', 'mobile-receipt', 'mobile-label'], 'articles' => ['connect-mobile-printer-android-bluetooth', 'install-windows-driver-label-printer', 'labels-skipping-or-misaligned']],
        'warehouse' => ['icon' => '<path d="M3 21V8l9-5 9 5v13"/><path d="M7 21v-9h10v9M7 16h10"/>',
            'sections' => ['label-4inch', 'label-industrial', 'mobile-label'], 'articles' => ['change-printer-ip-address', 'label-printer-calibration', 'label-design-software-for-xprinter']],
        'factory' => ['icon' => '<path d="M2 21V9l6 4V9l6 4V3h6a2 2 0 0 1 2 2v16z"/><path d="M7 17h.01M12 17h.01M17 17h.01"/>',
            'sections' => ['label-industrial', 'label-thermal-transfer', 'label-rfid'], 'articles' => ['esc-pos-tspl-zpl-explained', 'label-printer-calibration', 'label-design-software-for-xprinter']],
    ];

    /** @return array<string, int> key => id of its "Industry" value; a key without one has no models */
    public static function valueIds(): array
    {
        return ParameterValue::whereIn('solution', array_keys(self::ALL))->pluck('id', 'solution')->all();
    }

    public static function products(?int $valueId): Builder
    {
        return Product::published()->printers()->whereHas('parameterValues', fn ($q) => $q->whereKey($valueId ?? 0));
    }
}
