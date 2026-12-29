<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class CompanyLogoTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /** A noisy picture: the worst case for compression. */
    private function noisyPng(int $width, int $height): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        mt_srand(1);
        for ($x = 0; $x < $width; $x += 4) {
            for ($y = 0; $y < $height; $y += 4) {
                imagefilledrectangle($image, $x, $y, $x + 3, $y + 3, mt_rand(0, 0xFFFFFF));
            }
        }
        ob_start();
        imagepng($image);

        return UploadedFile::fake()->createWithContent('logo.png', ob_get_clean());
    }

    public function test_owner_uploads_replaces_and_removes_the_logo(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser('owner', $company, ['telegram_chat_id' => '5']);

        $this->actingAs($owner)->post('/marketplace/company/logo', ['logo' => $this->noisyPng(1200, 600)])->assertSessionHasNoErrors();
        $first = $company->fresh()->logo;
        Storage::disk('public')->assertExists($first);
        $bytes = Storage::disk('public')->get($first);
        $this->assertLessThanOrEqual(50 * 1024, strlen($bytes));
        [$width, $height, $type] = getimagesizefromstring($bytes);
        $this->assertSame([400, 200, IMAGETYPE_WEBP], [$width, $height, $type]);
        $this->get('/marketplace/company')->assertOk()->assertSee($first);
        $this->get('/partners/'.$company->slug)->assertOk()->assertSee($first);
        $this->get('/partners')->assertOk()->assertSee($first);

        $this->post('/marketplace/company/logo', ['logo' => UploadedFile::fake()->image('wide.jpg', 246, 64)])->assertSessionHasNoErrors();
        $second = $company->fresh()->logo;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);

        $this->delete('/marketplace/company/logo')->assertRedirect();
        $this->assertNull($company->fresh()->logo);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_transparent_background_stays_transparent(): void
    {
        $image = imagecreatetruecolor(200, 200);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        ob_start();
        imagepng($image);
        $company = $this->makeCompany();
        $this->actingAs($this->makeUser('owner', $company, ['telegram_chat_id' => '5']))
            ->post('/marketplace/company/logo', ['logo' => UploadedFile::fake()->createWithContent('a.png', ob_get_clean())])->assertSessionHasNoErrors();

        $saved = imagecreatefromstring(Storage::disk('public')->get($company->fresh()->logo));
        $this->assertSame(127, imagecolorsforindex($saved, imagecolorat($saved, 5, 5))['alpha']);
    }

    public function test_wrong_files_and_wrong_people_are_refused(): void
    {
        $company = $this->makeCompany();
        $this->actingAs($this->makeUser('owner', $company, ['telegram_chat_id' => '5']));

        foreach ([
            UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>'),
            UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;'),
            UploadedFile::fake()->image('tiny.png', 20, 20),
            UploadedFile::fake()->image('big.jpg', 300, 300)->size(3000),
        ] as $file) {
            $this->post('/marketplace/company/logo', ['logo' => $file])->assertSessionHasErrors(['logo' => __('logo.invalid', [], 'uz')]);
        }
        $this->assertNull($company->fresh()->logo);
        $this->assertSame([], Storage::disk('public')->allFiles());

        // An employee works with products, the company profile belongs to the owner.
        $this->actingAs($this->makeUser('user', $company, ['telegram_chat_id' => '6']))
            ->post('/marketplace/company/logo', ['logo' => UploadedFile::fake()->image('a.png', 200, 200)])->assertForbidden();
    }

    public function test_admin_can_remove_a_logo(): void
    {
        Storage::disk('public')->put('logos/a.webp', 'x');
        $company = $this->makeCompany(['logo' => 'logos/a.webp']);

        $this->actingAs($this->makeAdmin())->get('/admin/companies/'.$company->id)->assertOk()->assertSee('logos/a.webp');
        $this->delete('/admin/companies/'.$company->id.'/logo')->assertRedirect();
        $this->assertNull($company->fresh()->logo);
        Storage::disk('public')->assertMissing('logos/a.webp');
    }
}
