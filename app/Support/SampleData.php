<?php

namespace App\Support;

use App\Models\Address;
use App\Models\City;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\Lead;
use App\Models\Price;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Pricing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Sample dealer, employee, producer and buyer for Emulation. Always created inside a transaction that is rolled back.
 * Record ids are remembered in the admin's session and used again, so links keep working from page to page.
 */
class SampleData
{
    public const BUYER_TOKENS = ['SampleRequestSampleRequest000001', 'SampleRequestSampleRequest000002', 'SampleRequestSampleRequest000003'];

    private const COMPANY = '00000000-0000-4000-8000-0000000000c1';

    private const USERS = [
        'owner' => '00000000-0000-4000-8000-0000000000a1',
        'user' => '00000000-0000-4000-8000-0000000000a2',
        'producer' => '00000000-0000-4000-8000-0000000000a3',
        'client' => '00000000-0000-4000-8000-0000000000a4',
    ];

    private array $tables = [];

    /** @param array<string, int> $ids ids given to the same records in the previous request */
    public function __construct(private array $ids = []) {}

    public function ids(): array
    {
        return $this->ids;
    }

    public function tables(): array
    {
        return $this->tables;
    }

    public function create(string $role, string $lang): User
    {
        // Without events: no audit entries, messages or cache changes.
        return Model::withoutEvents(function () use ($role, $lang) {
            $company = $this->companies();
            $this->users($lang);
            $products = Product::published()->printers()->orderByRaw('photo is null')->orderBy('id')->limit(3)->get();
            $region = $this->address($company);
            $this->assortment($company, $products);
            $this->requests($company, $products, $region);
            $this->serials($products);

            return User::findOrFail(self::USERS[$role]);
        });
    }

    private function companies(): Company
    {
        foreach (['authorized_partner', 'authorized_distributor', 'none'] as $i => $badge) {
            $n = $i + 1;
            $this->add('company'.$n, new Company, [
                'id' => substr(self::COMPANY, 0, -1).$n,
                'name' => "Namuna {$n} MChJ", 'brand' => "Namuna diler {$n}", 'slug' => "namuna-diler-{$n}", 'inn' => "00000000{$n}",
                'phone' => '+998900000000', 'legal_form' => 'MChJ', 'types' => $n === 1 ? ['retail', 'partner', 'service'] : ['retail'],
                'status' => 'approved', 'vat_status' => 'payer', 'manufacturer_status' => $badge, 'trial_started_at' => now()->subDays(10),
            ]);
        }

        return Company::findOrFail(self::COMPANY);
    }

    private function users(string $lang): void
    {
        foreach (self::USERS as $role => $id) {
            DB::table('users')->insert([
                'id' => $id, 'name' => 'Namuna', 'last_name' => ucfirst($role), 'role' => $role, 'lang' => $lang,
                'company_id' => in_array($role, ['owner', 'user'], true) ? self::COMPANY : null,
                'email' => "{$role}@sample.invalid", 'phone' => '+99890000000'.array_search($role, array_keys(self::USERS), true),
                'password' => '!', 'permissions' => $role === 'user' ? json_encode(array_keys(User::PERMISSIONS)) : null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /** @return int|null region of the address */
    private function address(Company $company): ?int
    {
        $city = City::orderBy('id')->first();
        if ($city) {
            $this->add('address', new Address, ['company_id' => $company->id, 'city_id' => $city->id, 'name' => 'Namuna do\'kon', 'location' => '41.311081, 69.240562']);
        }

        return $city?->region_id;
    }

    private function assortment(Company $company, $products): void
    {
        foreach ($products as $i => $product) {
            $item = $this->add("item{$i}", new CompanyProduct, ['company_id' => $company->id, 'product_id' => $product->id, 'is_available' => true, 'quantity' => 10 - $i]);
            $retail = max(1_000_000 + $i * 250_000, (int) $product->min_price);
            foreach (['retail' => $retail, 'wholesale' => $retail - 100_000] as $type => $value) {
                $this->add("{$type}{$i}", new Price, ['company_product_id' => $item->id, 'type' => $type, 'value' => $value, 'currency' => 'uzs']);
            }
        }
        Pricing::refreshShowcase(CompanyProduct::where('company_id', $company->id));
    }

    private function requests(Company $company, $products, ?int $region): void
    {
        $buyer = ['name' => 'Namuna xaridor', 'phone' => '+998900000003', 'region_id' => $region, 'lang' => 'uz', 'product_id' => $products->first()?->id];

        $this->add('lead1', new Lead, $buyer + ['company_id' => $company->id, 'type' => 'dealer', 'source' => 'product_page', 'status' => 'new',
            'message' => 'Namuna: 2 ta printer kerak.', 'token' => self::BUYER_TOKENS[0]]);
        $this->add('lead2', new Lead, $buyer + ['company_id' => $company->id, 'assigned_user_id' => self::USERS['user'], 'type' => 'dealer', 'source' => 'partner_page',
            'status' => 'in_progress', 'message' => 'Namuna: narxi qancha?', 'reply' => 'Namuna javob: omborda bor.', 'accepted_at' => now(), 'replied_at' => now(), 'token' => self::BUYER_TOKENS[1]]);
        $this->add('lead3', new Lead, $buyer + ['type' => 'region', 'source' => 'region_form', 'status' => 'new',
            'message' => "Namuna: viloyat bo'yicha so'rov.", 'token' => str_repeat('SampleRe', 3).'gion0001']);

        $repair = ['kind' => 'repair', 'problem' => 'Namuna: chek chiqmayapti.', 'warranty' => 'unknown'] + $buyer;
        $this->add('service1', new ServiceRequest, $repair + ['code' => 'S-SAMPLE1', 'company_id' => $company->id, 'assigned_user_id' => self::USERS['user'],
            'status' => 'diagnosing', 'accepted_at' => now(), 'token' => self::BUYER_TOKENS[2]]);
        $this->add('service2', new ServiceRequest, $repair + ['code' => 'S-SAMPLE2', 'status' => 'new', 'token' => str_repeat('SampleRe', 3).'pair0001']);
    }

    private function serials($products): void
    {
        foreach ($products->isEmpty() ? [] : ['available', 'available', 'sold', 'registered', 'warranty_claim'] as $i => $status) {
            $this->add("serial{$i}", new ProductSerial, ['product_id' => $products[$i % $products->count()]->id, 'serial_number' => "SAMPLE-000{$i}", 'status' => $status]);
        }
    }

    private function add(string $key, Model $model, array $attributes): Model
    {
        $model->forceFill($attributes);

        // The id from the previous request, unless a real record has taken it since.
        $id = $this->ids[$key] ?? null;
        if (! $model->getKey() && $id && ! DB::table($model->getTable())->where('id', $id)->exists()) {
            $model->forceFill(['id' => $id]);
        }

        $model->save();
        $this->tables[$model->getTable()][] = $model->getKey();
        if ($model->getIncrementing()) {
            $this->ids[$key] = $model->getKey();
        }

        return $model;
    }
}
