<?php

namespace Tests\Feature;

use App\Models\CompanyCertificate;
use App\Notifications\XprinterStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
    }

    private function attach($company, array $data = [])
    {
        return $this->actingAs($this->makeAdmin())->post(route('admin.companies.certificates.store', $company), $data + [
            'title' => 'Authorized 2027', 'number' => 'XP-77', 'valid_until' => now()->addYear()->toDateString(),
            'file' => UploadedFile::fake()->create('cert.pdf', 40, 'application/pdf'),
        ]);
    }

    public function test_admin_attaches_and_the_owner_opens_it(): void
    {
        $owner = $this->makeOwnerWithCompany(['name' => 'Secret Trade', 'brand' => 'Secretbrand']);
        $company = $owner->company;
        $this->attach($company)->assertSessionHasNoErrors()->assertRedirect();

        $certificate = CompanyCertificate::sole();
        Storage::disk('local')->assertExists($certificate->file);
        Notification::assertSentTo($owner, XprinterStatusChanged::class, fn ($n) => str_contains($n->toTelegram($owner), 'Authorized 2027') && $n->toMail($owner));
        $this->actingAs($owner)->get(route('marketplace.company.show'))->assertOk()->assertSee('Authorized 2027');
        $this->get(route('marketplace.company.certificates.file', $certificate))->assertDownload('cert.pdf');
        $this->actingAs($this->makeAdmin())->get(route('admin.companies.show', $company))->assertOk()->assertSee('Authorized 2027');
        $this->get(route('admin.companies.certificates.file', [$company, $certificate]))->assertDownload('cert.pdf');

        $this->travel(2)->years();
        $this->assertTrue($certificate->fresh()->isExpired());

        $this->actingAs($this->makeAdmin())->delete(route('admin.companies.certificates.destroy', [$company, $certificate]))->assertRedirect();
        Storage::disk('local')->assertMissing($certificate->file);
        $this->assertSame(0, CompanyCertificate::count());
    }

    public function test_other_dealers_and_roles_have_no_access(): void
    {
        $company = $this->makeCompany();
        $this->attach($company);
        $certificate = CompanyCertificate::sole();
        $other = $this->makeOwnerWithCompany();

        $this->delete(route('admin.companies.certificates.destroy', [$other->company, $certificate]))->assertNotFound();
        $this->actingAs($other)->get(route('marketplace.company.certificates.file', $certificate))->assertNotFound();
        $this->get(route('admin.companies.certificates.file', [$company, $certificate]))->assertForbidden();
        $this->post(route('admin.companies.certificates.store', $other->company), ['title' => 'Self made'])->assertForbidden();
        $this->actingAs($this->makeProducer())->get(route('admin.companies.certificates.file', [$company, $certificate]))->assertForbidden();
        $this->post(route('admin.companies.certificates.store', $company), ['title' => 'x'])->assertForbidden();
        $this->get(route('partners.show', $company->slug))->assertDontSee('Authorized 2027');
        $this->assertSame(1, CompanyCertificate::count());
    }

    public function test_bad_input_and_companies_that_are_not_approved(): void
    {
        $this->attach($this->makeCompany(), ['title' => '', 'valid_until' => '2020-01-01', 'file' => UploadedFile::fake()->create('a.exe', 5)])
            ->assertSessionHasErrors(['title', 'valid_until', 'file'], null, 'certificate');
        $this->attach($this->makeCompany(['status' => 'pending']))->assertNotFound();
        $this->assertSame(0, CompanyCertificate::count());
    }

    public function test_the_owner_hears_about_a_new_status_once(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $form = ['name' => 'A', 'inn' => $owner->company->inn, 'status' => 'approved', 'vat_status' => 'non_payer', 'manufacturer_status' => 'authorized_partner'];
        $this->actingAs($this->makeAdmin());
        foreach ([1, 2] as $i) {
            $this->put(route('admin.companies.update', $owner->company), $form)->assertSessionHasNoErrors();
        }
        Notification::assertSentToTimes($owner, XprinterStatusChanged::class, 1);
    }
}
