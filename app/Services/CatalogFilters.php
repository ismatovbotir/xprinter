<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Parameter;
use App\Models\Product;
use App\Models\ProductParameterValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Checkboxes beside a catalog section: its yes/no parameters (linerless, auto-cutter) and parameters marked
 * as a filter. The values of a filter are listed as they are (operating system), split by "+" into single
 * parts (interface: "USB + LAN" counts for USB and for LAN) or joined into ranges (speed).
 */
class CatalogFilters
{
    /** In the order of the list, with a pattern for one part. Other parts (Scanner, GPIO, USB Host) are not a way to connect. */
    private const PORTS = [
        'USB' => '/^usb$/i', 'LAN' => '/^lan$|ethernet/i', 'Wi-Fi' => '/wi-?fi/i', 'Bluetooth' => '/bluetooth/i',
        'Serial' => '/serial|rs-?232/i', 'Parallel' => '/parallel|lpt/i', '4G' => '/4g/i',
    ];

    /**
     * One that every model or no model here has would not narrow the list, so it is left out unless it is ticked.
     *
     * @return Collection<int, array{id: int|string, parameter: Parameter, name: string, values: int[], every: bool, count: int, active: bool}>
     */
    public static function for(Request $request, Category $category): Collection
    {
        $ticked = array_map('strval', array_filter((array) $request->query('has'), 'is_scalar'));
        $here = Product::published()->inCategories($category->selfAndChildIds())->select('products.id');
        $total = (clone $here)->count();

        $filters = $category->parameters()->where(fn ($q) => $q->where('type', 'boolean')->orWhere('is_filter', true))
            ->with('translations', 'values.translations')->get()
            ->flatMap(fn (Parameter $p) => array_map(fn (array $f) => $f + ['parameter' => $p, 'every' => $p->filter_split === 'parts'], self::choices($p)));

        // A model often has several values of one range or port: it counts once.
        $models = ProductParameterValue::whereIn('parameter_value_id', $filters->pluck('values')->flatten())->whereIn('product_id', $here)
            ->toBase()->get(['parameter_value_id', 'product_id'])->groupBy('parameter_value_id')->map(fn ($rows) => $rows->pluck('product_id'));

        return $filters->map(fn (array $f) => $f + [
            'count' => collect($f['values'])->flatMap(fn ($id) => $models[$id] ?? [])->unique()->count(),
            'active' => in_array((string) $f['id'], $ticked, true),
        ])->filter(fn (array $f) => $f['active'] || ($f['count'] > 0 && $f['count'] < $total))->values();
    }

    /** Two values of one parameter: a model with either of them. Two ports: a model that has both. Different parameters: both. */
    public static function apply(Builder $query, Collection $filters): void
    {
        foreach ($filters->where('active', true)->groupBy('parameter.id') as $group) {
            foreach ($group[0]['every'] ? $group->pluck('values') : [$group->pluck('values')->flatten()->all()] as $values) {
                $query->whereHas('parameterValues', fn ($v) => $v->whereKey($values));
            }
        }
    }

    /** @return array<int, array{id: int|string, name: string, values: int[]}> */
    private static function choices(Parameter $parameter): array
    {
        if ($parameter->type === 'boolean') {
            return [['id' => $parameter->id, 'name' => $parameter->name(), 'values' => array_filter([$parameter->yesValueId()])]];
        }
        $names = $parameter->values->mapWithKeys(fn ($v) => [$v->id => (string) ($v->translations->firstWhere('lang', app()->getLocale()) ?? $v->translations->first())?->name]);

        return match (true) {
            $parameter->filter_split === 'parts' => self::parts($parameter, $names),
            $parameter->filter_split !== null => self::ranges($parameter, $names),
            default => $names->map(fn (string $name, int $id) => ['id' => "v{$id}", 'name' => $name, 'values' => [$id]])->values()->all(),
        };
    }

    private static function parts(Parameter $parameter, Collection $names): array
    {
        $parts = $names->map(fn (string $name) => array_map('trim', explode('+', $name)));

        return collect(self::PORTS)->map(fn (string $pattern, string $port) => [
            'id' => "p{$parameter->id}-".Str::slug($port),
            'name' => $port,
            'values' => $parts->filter(fn (array $p) => (bool) preg_grep($pattern, $p))->keys()->all(),
        ])->values()->all();
    }

    /** "101,200" makes up to 100, 101–199 and from 200; the unit is taken from the values. */
    private static function ranges(Parameter $parameter, Collection $names): array
    {
        $numbers = $names->filter(fn (string $name) => preg_match('/^\s*\d/', $name))->map(fn (string $name) => (float) str_replace(',', '.', $name));
        $unit = preg_replace('/^[\d\s.,]+/u', '', (string) $names->only($numbers->keys())->first());
        $starts = array_map('intval', explode(',', $parameter->filter_split));
        $ranges = [];

        foreach ([0, ...$starts] as $i => $from) {
            $next = $starts[$i] ?? null;
            $label = match (true) {
                $i === 0 => '≤ '.($next - 1),
                $next === null => "≥ {$from}",
                default => "{$from}–".($next - 1),
            };
            $ranges[] = [
                'id' => "p{$parameter->id}-{$from}",
                'name' => trim("{$label} {$unit}"),
                'values' => $numbers->filter(fn (float $n) => $n >= $from && ($next === null || $n < $next))->keys()->all(),
            ];
        }

        return $ranges;
    }
}
