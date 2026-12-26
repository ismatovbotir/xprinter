<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelRedirectTest extends TestCase
{
    use RefreshDatabase;

    public static function cases(): array
    {
        return [
            'admin'                 => ['admin', null, '/admin'],
            'producer'              => ['producer', null, '/producer'],
            'owner, approved'       => ['owner', 'approved', '/marketplace'],
            'owner, pending'        => ['owner', 'pending', '/marketplace/pending'],
            'owner without company' => ['owner', null, '/marketplace/onboarding'],
            'user, approved'        => ['user', 'approved', '/marketplace'],
            'client'                => ['client', null, '/'],
        ];
    }

    #[DataProvider('cases')]
    public function test_panel_sends_each_role_to_its_area(string $role, ?string $companyStatus, string $path): void
    {
        $company = $companyStatus
            ? Company::create(['name' => 'Test', 'inn' => '123456789', 'phone' => '+998900000000', 'slug' => 'test', 'types' => ['retail'], 'status' => $companyStatus])
            : null;
        $user = User::factory()->create(['role' => $role, 'company_id' => $company?->id]);

        $this->actingAs($user)->get('/panel')->assertRedirect($path);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/panel')->assertRedirect(route('login'));
    }
}
