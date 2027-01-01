<?php

namespace App\Services\Company;

use App\Models\Address;
use App\Models\Region;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Company details by INN from hippo.uz: GET {HIPPO_URL}/company/get/{inn}, with
 * "Authorization: Basic {HIPPO_TOKEN}" or HTTP basic auth (HIPPO_USERNAME + HIPPO_PASSWORD).
 * Found companies are cached for a day, unknown INNs for 10 minutes.
 * A VAT registration code means the company is a VAT payer.
 */
class HippoRegistry
{
    /** Region code (first digits of the district id) => regions.translations uz name. */
    private const REGIONS = [
        '03' => 'Andijon viloyati', '06' => 'Buxoro viloyati', '08' => 'Jizzax viloyati', '10' => 'Qashqadaryo viloyati',
        '12' => 'Navoiy viloyati', '14' => 'Namangan viloyati', '18' => 'Samarqand viloyati', '22' => 'Surxondaryo viloyati',
        '24' => 'Sirdaryo viloyati', '26' => 'Toshkent shahri', '27' => 'Toshkent viloyati', '30' => "Farg'ona viloyati",
        '33' => 'Xorazm viloyati', '35' => "Qoraqalpog'iston Respublikasi",
    ];

    public function isConfigured(): bool
    {
        $c = config('services.hippo');

        return filled($c['url'] ?? null)
            && (filled($c['token'] ?? null) || (filled($c['username'] ?? null) && filled($c['password'] ?? null)));
    }

    /**
     * @return array{name: string, director: ?string, address: ?string, region: ?string, vat_payer: ?bool, active: ?bool, branch: ?array{name: ?string, address: ?string, point: ?string}}|null
     *
     * @throws RegistryUnavailable
     */
    public function find(string $inn): ?array
    {
        if (! $this->isConfigured() || ! preg_match('/^(\d{9}|\d{14})$/', $inn)) {
            return null;
        }

        $key = "hippo:company:v3:{$inn}";
        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached ?: null;
        }

        $info = $this->fetch($inn);
        Cache::put($key, $info ?? [], $info ? now()->addDay() : now()->addMinutes(10));

        return $info;
    }

    /** Our region id for the registry's region, to preselect it in the form. */
    public function regionId(array $info): ?int
    {
        return $info['region']
            ? Region::whereHas('translations', fn ($q) => $q->where('lang', 'uz')->where('name', $info['region']))->value('id')
            : null;
    }

    private function fetch(string $inn): ?array
    {
        $c = config('services.hippo');

        try {
            $request = filled($c['token'] ?? null)
                ? Http::withToken($c['token'], 'Basic')
                : Http::withBasicAuth($c['username'], $c['password']);
            $response = $request->acceptJson()->connectTimeout(3)->timeout(5)
                ->get(rtrim($c['url'], '/')."/company/get/{$inn}");
        } catch (ConnectionException $e) {
            Log::warning('hippo.uz is unreachable', ['message' => $e->getMessage()]);
            throw new RegistryUnavailable('hippo.uz is unreachable', 0, $e);
        }

        if ($response->status() === 404) {
            return null;
        }
        if ($response->failed()) {
            Log::warning('hippo.uz lookup failed', ['status' => $response->status()]);
            throw new RegistryUnavailable('hippo.uz answered '.$response->status());
        }

        $data = $response->json();
        $info = is_array($data) ? $this->parse($data) : null;
        if (! $info && filled($data)) {
            // An unknown shape: log the keys (not the values) so the mapping can be fixed.
            Log::notice('hippo.uz: unrecognised response', ['keys' => is_array($data) ? array_keys(Arr::dot($data)) : gettype($data)]);
        }

        return $info;
    }

    /** Tolerant of wrappers (data/result/company) and naming styles. */
    private function parse(array $data): ?array
    {
        foreach (['data', 'result', 'company', 'payload'] as $wrap) {
            if (isset($data[$wrap]) && is_array($data[$wrap]) && ! array_is_list($data[$wrap])) {
                $data = $data[$wrap];
            }
        }

        $flat = [];
        foreach (Arr::dot($data) as $k => $v) {
            $flat[strtolower(str_replace(['_', '-'], '', (string) $k))] = $v;
        }
        $pick = function (string ...$keys) use ($flat): ?string {
            foreach ($keys as $k) {
                if (is_scalar($flat[$k] ?? null) && trim((string) $flat[$k]) !== '') {
                    return html_entity_decode(trim((string) $flat[$k]), ENT_QUOTES);
                }
            }

            return null;
        };

        $name = $pick('shortname', 'name', 'companyname', 'fullname', 'title', 'nameru', 'nameuz');
        if ($name === null) {
            return null;
        }

        $vat = null;
        foreach (['isvat', 'vatpayer', 'isvatpayer', 'vat', 'vatstatus', 'statusvat'] as $k) {
            if (filled($flat[$k] ?? null)) {
                $vat = filter_var($flat[$k], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE)
                    ?? (is_numeric($flat[$k]) ? (int) $flat[$k] > 0 : null);
                break;
            }
        }
        if ($vat === null && $pick('vatregcode', 'vatcode', 'vatnumber', 'vatregnumber')) {
            $vat = true;
        }

        $district = preg_replace('/\D/', '', (string) $pick('districtid', 'district', 'ns11code'));
        $status = $pick('statuscode');

        return [
            'name' => $name,
            'director' => $pick('director', 'directorname', 'directorfullname', 'head', 'manager'),
            'address' => $pick('address', 'legaladdress', 'fulladdress'),
            'region' => strlen($district) >= 3
                ? (self::REGIONS[str_pad(substr($district, 0, -2), 2, '0', STR_PAD_LEFT)] ?? null)
                : null,
            'vat_payer' => $vat,
            'active' => $status === null ? null : (int) $status === 0,
            'branch' => $this->branch($data['branches'] ?? null),
        ];
    }

    /**
     * The working branch the company's first location is made from: the first one with a point
     * inside Uzbekistan, otherwise the first one.
     *
     * @return array{name: ?string, address: ?string, point: ?string}|null
     */
    private function branch(mixed $branches): ?array
    {
        $first = null;
        foreach (is_array($branches) ? $branches : [] as $branch) {
            if (! is_array($branch) || ! empty($branch['is_deleted'])) {
                continue;
            }
            $text = fn (string $key): ?string => is_scalar($branch[$key] ?? null)
                ? (trim(html_entity_decode((string) $branch[$key], ENT_QUOTES)) ?: null)
                : null;
            $lat = $branch['latitude'] ?? null;
            $lng = $branch['longitude'] ?? null;
            $point = is_numeric($lat) && is_numeric($lng) ? [round((float) $lat, 6), round((float) $lng, 6)] : null;
            $found = ['name' => $text('name'), 'address' => $text('address'),
                'point' => Address::inUzbekistan($point) ? "{$point[0]}, {$point[1]}" : null];
            if ($found['point']) {
                return $found;
            }
            $first ??= $found;
        }

        return $first;
    }
}
