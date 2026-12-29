<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Parameter;
use App\Support\Icons;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** Icon or own image of a category and a parameter. */
class PictureTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private const NAMES = ['name_uz' => 'Nomi', 'name_ru' => 'Имя', 'name_en' => 'Name'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs($this->makeAdmin());
    }

    public function test_category_icon_is_in_the_catalog_menu_and_its_image_on_the_home_tile(): void
    {
        $this->get(route('admin.categories.create'))->assertOk()->assertSee('name="icon"', false);
        $this->post(route('admin.categories.store'), self::NAMES + ['icon' => 'cloud', 'image' => UploadedFile::fake()->image('c.png')])->assertSessionHasNoErrors();
        $category = Category::sole();
        Storage::disk('public')->assertExists($category->image);
        $this->makeProduct(['category_id' => $category->id]);

        $this->get(route('catalog'))->assertOk()->assertSee(Icons::svg('cloud'), false)->assertDontSee($category->imageUrl());
        $this->get(route('home'))->assertOk()->assertSee($category->imageUrl());
        $this->get(route('admin.categories.index'))->assertOk()->assertSee(Icons::svg('cloud'), false);

        // A new image replaces the file; "remove" deletes it.
        $first = $category->image;
        $update = fn (array $data) => $this->put(route('admin.categories.update', $category), self::NAMES + $data)->assertSessionHasNoErrors();
        $update(['icon' => 'cloud', 'image' => UploadedFile::fake()->image('d.png')]);
        $second = $category->refresh()->image;
        Storage::disk('public')->assertMissing($first)->assertExists($second);
        $update(['icon' => '', 'remove_image' => 1]);
        Storage::disk('public')->assertMissing($second);
        $this->assertNull($category->refresh()->image);
        $this->assertNull($category->icon);
        $this->get(route('home'))->assertOk()->assertDontSee($second);
    }

    public function test_parameter_picture_is_on_the_product_page_and_quick_edit_keeps_it(): void
    {
        $this->post(route('admin.parameters.store'), self::NAMES + ['type' => 'string', 'is_tag' => 1, 'icon' => 'speed'])->assertSessionHasNoErrors();
        $parameter = Parameter::sole();
        $value = $parameter->values()->create();
        $value->translations()->create(['lang' => 'uz', 'name' => '200']);
        $product = $this->makeProduct();
        $product->parameterValues()->attach($value);
        $page = route('products.show', [$product->category->slug, $product->slug]);
        $this->get($page)->assertOk()->assertSee(Icons::svg('speed'), false);
        $this->get(route('admin.parameters.edit', $parameter))->assertOk()->assertSee('value="speed" class="sr-only" checked', false);

        // The panel on the category page sends only names and type.
        $this->put(route('admin.parameters.update', $parameter), self::NAMES + ['type' => 'string'])->assertSessionHasNoErrors();
        $this->assertSame('speed', $parameter->refresh()->icon);
        $this->assertTrue($parameter->is_tag);

        $this->put(route('admin.parameters.update', $parameter), self::NAMES + ['is_tag' => 0, 'is_filter' => 1, 'icon' => 'speed', 'image' => UploadedFile::fake()->image('p.png')]);
        $image = $parameter->refresh()->image;
        $this->assertFalse($parameter->is_tag);
        $this->assertTrue($parameter->is_filter);
        $this->get($page)->assertOk()->assertSee($parameter->imageUrl())->assertDontSee(Icons::svg('speed'), false);

        $product->parameterValues()->detach();
        $this->delete(route('admin.parameters.destroy', $parameter));
        Storage::disk('public')->assertMissing($image);
    }

    public function test_unknown_icons_and_svg_files_are_refused(): void
    {
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->post(route('admin.categories.store'), self::NAMES + ['icon' => 'nope', 'image' => $svg])->assertSessionHasErrors(['icon', 'image']);
        $this->assertSame(0, Category::count());
    }
}
