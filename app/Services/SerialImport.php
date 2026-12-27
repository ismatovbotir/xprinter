<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\ServiceRequest;

/** Reads the factory's CSV (first column, one serial per line) and adds the numbers to one model. */
class SerialImport
{
    /**
     * "other" lists numbers that already belong to another model; they are not changed.
     *
     * @return array{created: int, skipped: int, other: string[], invalid: string[]}
     */
    public function run(Product $product, string $csv): array
    {
        $serials = [];
        $invalid = [];
        $skipped = 0;

        $lines = preg_split('/\R/', preg_replace('/^\xEF\xBB\xBF/', '', $csv));
        foreach ($lines as $i => $line) {
            $raw = trim(preg_split('/[;,\t]/', $line)[0], " \t\"'");
            // "Serial number", "SN", "S/N": the header row
            if ($raw === '' || ($i === 0 && preg_match('~^(s/?n|serial.*|seriya.*|сери.*)$~iu', $raw) && ! preg_match('/\d/', $raw))) {
                continue;
            }
            // Excel's 8.6E+14 has lost its last digits.
            if (! preg_match('~^[A-Za-z0-9][A-Za-z0-9 ./_-]{2,63}$~', $raw) || preg_match('/^\d[.]\d+E\d+$/i', $raw)) {
                $invalid[] = mb_strimwidth(mb_scrub($raw), 0, 40, '…');

                continue;
            }
            $serial = ServiceRequest::normalizeSerial($raw);
            isset($serials[$serial]) ? $skipped++ : $serials[$serial] = true;
        }

        $created = 0;
        $other = [];
        foreach (array_chunk(array_map('strval', array_keys($serials)), 500) as $chunk) {
            $existing = ProductSerial::whereIn('serial_number', $chunk)->pluck('product_id', 'serial_number');
            foreach ($existing as $serial => $productId) {
                (int) $productId === $product->id ? $skipped++ : $other[] = (string) $serial;
            }

            $new = array_filter($chunk, fn (string $serial) => ! $existing->has($serial));
            $created += ProductSerial::insertOrIgnore(array_map(fn (string $serial) => [
                'product_id' => $product->id,
                'serial_number' => $serial,
                'status' => 'available',
                'created_at' => now(),
                'updated_at' => now(),
            ], array_values($new)));
        }

        // One journal line per file: a line per number would bury everything else.
        if ($created) {
            activity('serials')->performedOn($product)->causedBy(auth()->user())->event('imported')
                ->withProperties(['model' => $product->model_number, 'created' => $created, 'skipped' => $skipped, 'other_model' => count($other)])
                ->log('serials imported');
        }

        return compact('created', 'skipped', 'other', 'invalid');
    }
}
