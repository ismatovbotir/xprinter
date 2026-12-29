<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Parameter;
use Illuminate\Database\Seeder;

/** First icons of categories and parameters. Only empty ones are filled: the admin's choice stays. Run it last. */
class IconSeeder extends Seeder
{
    /** Main sections and part sections; other subcategories stay without one, so the menu looks even. */
    private const CATEGORIES = [
        'receipt-printers' => 'receipt', 'label-printers' => 'label',
        'cloud-printers' => 'cloud', 'linerless-printers' => 'linerless', 'kiosk-printers' => 'kiosk',
        'mobile-printers' => 'mobile', 'dot-matrix-printers' => 'matrix', 'consumer-electronics' => 'home',
        'accessories' => 'box', 'addon-cutter' => 'cutter', 'addon-peeler' => 'peeler', 'addon-label-holder' => 'roll',
        'spare-parts' => 'tools', 'spare-print-heads' => 'heat', 'spare-rollers' => 'roller', 'spare-boards' => 'chip', 'spare-power' => 'power',
    ];

    /** By English name: parameters have no slug. */
    private const PARAMETERS = [
        'Paper Width' => 'width', 'Print Speed' => 'speed', 'Resolution' => 'resolution', 'Interface' => 'plug',
        'Connectivity' => 'wifi', 'Auto-cutter' => 'cutter', 'Color' => 'color', 'Paper adjuster' => 'width',
        'Operating system' => 'monitor', 'Industry' => 'shop', 'Print width' => 'width', '2D codes' => 'qr', 'Command language' => 'code', 'Paper type' => 'label', 'Battery' => 'battery', 'Linerless printing' => 'linerless', 'Work environment' => 'kitchen',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $slug => $icon) {
            Category::where('slug', $slug)->whereNull('icon')->whereNull('image')->first()?->update(['icon' => $icon]);
        }
        foreach (self::PARAMETERS as $name => $icon) {
            Parameter::whereNull('icon')->whereNull('image')
                ->whereHas('translations', fn ($q) => $q->where('lang', 'en')->where('name', $name))
                ->get()->each->update(['icon' => $icon]);
        }
    }
}
