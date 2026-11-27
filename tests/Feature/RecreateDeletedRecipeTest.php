<?php

namespace Tests\Feature;

use App\Enums\ShopUserType;
use App\Models\BreadCategory;
use App\Models\Currency;
use App\Models\Ingredient;
use App\Models\MeasurementUnit;
use App\Models\Recipe;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Prodda: ishlab chiqarishda ishlatilgan retsept o'chirilib, o'sha mahsulotga
 * yangi retsept yaratilganda eski retseptni forceDelete qilish FK xatosi
 * (productions.recipe_id) bilan 500 qaytarardi.
 */
class RecreateDeletedRecipeTest extends TestCase
{
    use RefreshDatabase;

    public function test_recipe_can_be_recreated_after_deleting_one_used_in_production(): void
    {
        $this->seed(CurrencySeeder::class);
        $uzs = Currency::query()->where('code', 'UZS')->value('id');
        $owner = User::factory()->create();
        $shop = Shop::create(['name' => 'Non', 'slug' => 'non-' . Str::random(5), 'is_active' => true, 'currency_id' => $uzs]);
        $owner->shops()->attach($shop->id, ['user_type' => ShopUserType::Owner]);
        $product = BreadCategory::create(['shop_id' => $shop->id, 'name' => 'Non', 'selling_price' => 3000, 'currency_id' => $uzs]);
        $un = Ingredient::create(['shop_id' => $shop->id, 'name' => 'Un', 'unit' => 'kg', 'price_per_unit' => 5000, 'currency_id' => $uzs, 'is_flour' => true]);

        $qop = MeasurementUnit::firstOrCreate(['code' => 'qop'], [
            'type' => 'batch',
            'name_uz' => 'Qop', 'name_uz_cyrl' => 'Қоп', 'name_ru' => 'Мешок',
            'name_kk' => 'Қап', 'name_ky' => 'Кап', 'name_tr' => 'Çuval',
            'icon' => '🧺', 'sort_order' => 1, 'is_active' => true,
        ]);

        $payload = [
            'measurement_unit_id' => $qop->id,
            'name' => 'Non',
            'bread_category_id' => $product->id,
            'output_quantity' => 100,
            'ingredients' => [['ingredient_id' => $un->id, 'quantity' => 50]],
        ];

        $oldId = $this->actingAs($owner)
            ->postJson("/api/v1/shops/{$shop->id}/recipes", $payload)
            ->assertCreated()
            ->json('data.recipe.id');

        $this->postJson("/api/v1/shops/{$shop->id}/productions", [
            'recipe_id' => $oldId,
            'batch_count' => 1,
            'bread_category_id' => $product->id,
            'date' => now()->toDateString(),
        ])->assertSuccessful();

        $this->deleteJson("/api/v1/shops/{$shop->id}/recipes/{$oldId}")->assertSuccessful();

        $newId = $this->postJson("/api/v1/shops/{$shop->id}/recipes", $payload)
            ->assertCreated()
            ->json('data.recipe.id');

        $this->assertNotSame($oldId, $newId);
        // Eski retsept tarix uchun saqlanadi, mahsulotdan ajratilgan.
        $old = Recipe::withTrashed()->find($oldId);
        $this->assertNotNull($old);
        $this->assertNull($old->bread_category_id);
        $this->assertSame(1, DB::table('productions')->where('recipe_id', $oldId)->count());
    }
}
