<?php

namespace Tests\Feature;

use App\Models\CompanyCertificate;
use App\Notifications\ProducerDecision;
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
        return $this->actingAs($this->makeProducer())->post(route('producer.partners.certificates.store', $company), $data + [
            'title' => 'Authorized 2027', 'number' => 'XP-77', 'valid_until' => now()->addYear()->toDateString(),
            'file' => UploadedFile::fake()->create('cert.pdf', 40, 'application/pdf'),
        ]);
    }

    public function test_producer_attaches_and_the_owner_and_admin_open_it(): void
    {
        $owner = $this->makeOwnerWithCompany(['name' => 'Secret Trade', 'brand' => 'Secretbrand']);
        $company = $owner->company;
        $this->attach($company)->assertSessionHasNoErrors()->assertRedirect();

        $certificate = CompanyCertificate::sole();
        Storage::disk('local')->assertExists($certificate->file);
        Notification::assertSentTo($owner, ProducerDecision::class, fn ($n) => str_contains($n->toTelegram($owner), 'Authorized 2027') && $n->toMail($owner));
        $this->get(route('producer.partners.show', $company))->assertOk()->assertSee('XP-77')->assertSee($company->anonymousCode())
            ->assertDontSee('Secret Trade')->assertDontSee('Secretbrand')->assertDontSee($company->inn);
        $this->get(route('producer.partners.certificates.file', [$company, $certificate]))->assertDownload('cert.pdf');

        $this->actingAs($owner)->get(route('marketplace.company.show'))->assertOk()->assertSee('Authorized 2027');
        $this->get(route('marketplace.company.certificates.file', $certificate))->assertDownload('cert.pdf');
        $this->actingAs($this->makeAdmin())->get(route('admin.companies.show', $company))->assertOk()->assertSee('Authorized 2027');
        $this->get(route('admin.companies.certificates.file', [$company, $certificate]))->assertDownload('cert.pdf');

        $this->travel(2)->years();
        $this->assertTrue($certificate->fresh()->isExpired());

        $this->actingAs($this->makeProducer())->delete(route('producer.partners.certificates.destroy', [$company, $certificate]))->assertRedirect();
        Storage::disk('local')->assertMissing($certificate->file);
        $this->assertSame(0, CompanyCertificate::count());
    }

    public function test_other_dealers_and_roles_have_no_access(): void
    {
        $company = $this->makeCompany();
        $this->attach($company);
        $certificate = CompanyCertificate::sole();
        $other = $this->makeOwnerWithCompany();

        $this->delete(route('producer.partners.certificates.destroy', [$other->company, $certificate]))->assertNotFound();
        $this->actingAs($other)->get(route('marketplace.company.certificates.file', $certificate))->assertNotFound();
        $this->get(route('producer.partners.show', $company))->assertForbidden();
        $this->post(route('producer.partners.certificates.store', $other->company), ['title' => 'Self made'])->assertForbidden();
        $this->get(route('partners.show', $company->slug))->assertDontSee('Authorized 2027');
        $this->assertSame(1, CompanyCertificate::count());
    }

    public function test_bad_input_and_companies_that_are_not_approved(): void
    {
        $this->attach($this->makeCompany(), ['title' => '', 'valid_until' => '2020-01-01', 'file' => UploadedFile::fake()->create('a.exe', 5)])
            ->assertSessionHasErrors(['title', 'valid_until', 'file']);
        $this->attach($this->makeCompany(['status' => 'pending']))->assertNotFound();
        $this->assertSame(0, CompanyCertificate::count());
    }

    public function test_the_owner_hears_about_a_new_status_once(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $url = route('producer.partners.status', $owner->company);
        $this->actingAs($this->makeProducer())->patch($url, ['manufacturer_status' => 'authorized_partner'])->assertRedirect();
        $this->patch($url, ['manufacturer_status' => 'authorized_partner'])->assertRedirect();
        Notification::assertSentToTimes($owner, ProducerDecision::class, 1);
    }
}
