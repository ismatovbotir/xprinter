<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\ProductTextSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTextsTest extends TestCase
{
    use RefreshDatabase;

    private function texts(): array
    {
        return json_decode(file_get_contents(database_path('seeders/data/product-texts.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_only_automatic_texts_are_replaced(): void
    {
        $product = Product::create(['category_id' => Category::create(['slug' => 'receipt-80mm'])->id, 'slug' => 'xp-q890k', 'model_number' => 'XP-Q890K']);
        foreach ([
            'uz' => "Xprinter XP-Q890K — chek printeri. O'zbekistonda rasmiy kafolat va servis bilan.",
            'ru' => 'Текст, который написал админ',
            'en' => "• Printing\n• Cutter",
        ] as $lang => $text) {
            $product->translations()->create(['lang' => $lang, 'name' => 'XP-Q890K', 'description' => $text]);
        }

        $this->seed(ProductTextSeeder::class);
        $this->seed(ProductTextSeeder::class);

        $texts = $product->translations()->pluck('description', 'lang');
        $this->assertSame($this->texts()['xp-q890k']['uz'], $texts['uz']);
        $this->assertSame('Текст, который написал админ', $texts['ru']);
        $this->assertSame($this->texts()['xp-q890k']['en'], $texts['en']);
    }

    public function test_every_text_is_complete_unique_and_follows_the_wording_rules(): void
    {
        $texts = $this->texts();
        $this->assertCount(144, $texts);
        foreach (['uz', 'ru', 'en'] as $lang) {
            $column = array_column($texts, $lang);
            $this->assertCount(144, array_unique($column), $lang);
            foreach ($column as $text) {
                $this->assertGreaterThan(100, mb_strlen($text));
                $this->assertDoesNotMatchRegularExpression('/12 (oy|месяц|month)|НДС|QQS|\bVAT\b|эксклюзив|exclusive|<|>/ui', $text);
            }
        }
    }
}
