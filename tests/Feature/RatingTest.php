<?php

namespace Tests\Feature;

use App\Enums\ShopUserType;
use App\Models\BreadCategory;
use App\Models\Currency;
use App\Models\Ingredient;
use App\Models\MeasurementUnit;
use App\Models\RatingPoint;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class RatingTest extends TestCase
{
    use RefreshDatabase;

    private string $uzs;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CurrencySeeder::class);
        $this->uzs = Currency::query()->where('code', 'UZS')->value('id');
    }

    /** @return array{0: User, 1: Shop, 2: BreadCategory} */
    private function business(string $name, bool $premium = false): array
    {
        $owner = User::factory()->create([
            'access_source' => $premium ? 'paid' : 'trial',
            'access_until' => now()->addDays(30),
        ]);
        $shop = Shop::create(['name' => $name, 'slug' => Str::slug($name) . '-' . Str::random(4), 'is_active' => true, 'currency_id' => $this->uzs]);
        $owner->shops()->attach($shop->id, ['user_type' => ShopUserType::Owner]);
        $product = BreadCategory::create(['shop_id' => $shop->id, 'name' => 'Non', 'selling_price' => 3000, 'currency_id' => $this->uzs]);

        return [$owner, $shop, $product];
    }

    private function produce(User $owner, Shop $shop, BreadCategory $product): void
    {
        $this->actingAs($owner)->postJson("/api/v1/shops/{$shop->id}/productions", [
            'date' => now()->toDateString(),
            'items' => [['bread_category_id' => $product->id, 'quantity' => 100]],
        ])->assertSuccessful();
    }

    public function test_production_gives_one_point_per_day(): void
    {
        [$owner, $shop, $product] = $this->business('Non uyi');

        $this->produce($owner, $shop, $product);
        $this->produce($owner, $shop, $product);

        $this->assertSame(1, (int) $shop->ratingPoints()->sum('points'));

        $this->travel(1)->days();
        $this->produce($owner, $shop, $product);
        $this->assertSame(2, (int) $shop->ratingPoints()->sum('points'));
    }

    public function test_setup_points_after_first_recipe(): void
    {
        [$owner, $shop, $product] = $this->business('Non uyi');
        $un = Ingredient::create(['shop_id' => $shop->id, 'name' => 'Un', 'unit' => 'kg', 'price_per_unit' => 5000, 'currency_id' => $this->uzs, 'is_flour' => true]);
        $qop = MeasurementUnit::firstOrCreate(['code' => 'qop'], [
            'type' => 'batch', 'name_uz' => 'Qop', 'name_uz_cyrl' => 'Қоп', 'name_ru' => 'Мешок',
            'name_kk' => 'Қап', 'name_ky' => 'Кап', 'name_tr' => 'Çuval', 'icon' => '🧺', 'sort_order' => 1, 'is_active' => true,
        ]);

        $this->actingAs($owner)->postJson("/api/v1/shops/{$shop->id}/recipes", [
            'name' => 'Non',
            'bread_category_id' => $product->id,
            'measurement_unit_id' => $qop->id,
            'output_quantity' => 100,
            'ingredients' => [['ingredient_id' => $un->id, 'quantity' => 50]],
        ])->assertCreated();

        $this->assertDatabaseHas('rating_points', ['shop_id' => $shop->id, 'type' => 'setup', 'points' => 3]);

        $unseen = $this->getJson("/api/v1/shops/{$shop->id}/rating/unseen")->assertOk()->json('data.items');
        $this->assertSame('setup', $unseen[0]['type']);

        $this->postJson("/api/v1/shops/{$shop->id}/rating/seen")->assertOk();
        $this->assertCount(0, $this->getJson("/api/v1/shops/{$shop->id}/rating/unseen")->json('data.items'));
    }

    public function test_premium_grant_gives_points_and_leaderboard_has_only_premium(): void
    {
        [$a, $shopA, $pA] = $this->business('Oltin non', premium: true);
        [$b, $shopB, $pB] = $this->business('Bepul non');
        [$c, $shopC] = $this->business('Kumush non');

        // Admin premium ochdi — 30 ball.
        $c->update(['access_source' => 'paid', 'access_until' => now()->addMonth()]);
        $this->assertSame(30, (int) $shopC->ratingPoints()->sum('points'));

        $this->produce($a, $shopA, $pA);
        $this->produce($b, $shopB, $pB);

        $res = $this->actingAs($b)->getJson("/api/v1/shops/{$shopB->id}/rating")->assertOk();
        $names = collect($res->json('data.leaders'))->pluck('name')->all();

        // A: premium ballari backfill'da emas (factory bilan yaratilgan) — faqat 1;
        // C: 30 ball. Bepul biznes ro'yxatda yo'q, lekin o'z balini ko'radi.
        $this->assertSame(['Kumush non', 'Oltin non'], $names);
        $this->assertFalse($res->json('data.me.is_premium'));
        $this->assertNull($res->json('data.me.rank'));
        $this->assertSame(1, $res->json('data.me.points'));
        $this->assertSame(30, $res->json('data.rules.premium'));
    }

    public function test_business_detail_shows_only_enabled_fields(): void
    {
        [$a, $shopA] = $this->business('Oltin non', premium: true);
        [$b, $shopB] = $this->business('Bepul non');

        $a->forceFill(['phone' => '+998901112233'])->save();
        $this->actingAs($a)->putJson("/api/v1/shops/{$shopA->id}/rating/settings", [
            'show_products' => true,
        ])->assertOk();

        $res = $this->actingAs($b)->getJson("/api/v1/shops/{$shopB->id}/rating/businesses/{$shopA->id}")->assertOk();
        $this->assertNull($res->json('data.business.phone'));
        $this->assertNull($res->json('data.business.location'));
        $this->assertSame('Non', $res->json('data.business.products.0.name'));

        $this->actingAs($a)->putJson("/api/v1/shops/{$shopA->id}/rating/settings", [
            'show_phone' => true,
            'show_location' => true,
            'latitude' => 41.31,
            'longitude' => 69.24,
        ])->assertOk();

        $res = $this->actingAs($b)->getJson("/api/v1/shops/{$shopB->id}/rating/businesses/{$shopA->id}")->assertOk();
        $this->assertSame('+998901112233', $res->json('data.business.phone'));
        $this->assertEqualsWithDelta(41.31, $res->json('data.business.location.latitude'), 0.001);

        // Premium bo'lmagan biznesni boshqalar ocholmaydi.
        $this->actingAs($a)->getJson("/api/v1/shops/{$shopA->id}/rating/businesses/{$shopB->id}")->assertNotFound();
    }

    public function test_phone_requires_linked_owner_phone_and_breakdown_is_returned(): void
    {
        [$owner, $shop, $product] = $this->business('Email non');
        // Google/email bilan kirgan — raqam yo'q.
        $owner->forceFill(['phone' => null])->save();

        $this->actingAs($owner)->putJson("/api/v1/shops/{$shop->id}/rating/settings", ['show_phone' => true])
            ->assertStatus(422);
        $this->assertFalse($shop->refresh()->rating_show_phone);

        $owner->forceFill(['phone' => '+998901234567'])->save();
        $this->putJson("/api/v1/shops/{$shop->id}/rating/settings", ['show_phone' => true])
            ->assertOk()
            ->assertJsonPath('data.settings.phone', '+998901234567');

        $this->produce($owner, $shop, $product);
        $this->getJson("/api/v1/shops/{$shop->id}/rating/history")
            ->assertOk()
            ->assertJsonPath('data.breakdown.production', 1);
    }

    public function test_only_owner_changes_settings_and_shop_image(): void
    {
        Storage::fake('public');
        [$owner, $shop, $product] = $this->business('Non uyi');
        $seller = User::factory()->create();
        $seller->shops()->attach($shop->id, ['user_type' => ShopUserType::Seller, 'permissions' => []]);

        $this->actingAs($seller)->putJson("/api/v1/shops/{$shop->id}/rating/settings", ['show_phone' => true])->assertForbidden();
        $this->actingAs($seller)->postJson("/api/v1/shops/{$shop->id}/image", ['image' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();

        $url = $this->actingAs($owner)->postJson("/api/v1/shops/{$shop->id}/image", [
            'image' => UploadedFile::fake()->image('a.jpg'),
        ])->assertOk()->json('data.image_url');
        $this->assertNotNull($url);
        Storage::disk('public')->assertExists($shop->refresh()->image_path);

        $img = $this->postJson("/api/v1/shops/{$shop->id}/bread-categories/{$product->id}/image", [
            'image' => UploadedFile::fake()->image('p.png'),
        ])->assertOk()->json('data.bread_category.image_url');
        $this->assertNotNull($img);

        $this->deleteJson("/api/v1/shops/{$shop->id}/bread-categories/{$product->id}/image")
            ->assertOk()
            ->assertJsonPath('data.bread_category.image_url', null);
    }

    public function test_backfill_is_idempotent_and_marked_seen(): void
    {
        [$owner, $shop, $product] = $this->business('Non uyi', premium: true);
        $this->produce($owner, $shop, $product);
        RatingPoint::query()->delete();

        $this->artisan('rating:backfill')->assertSuccessful();
        $this->artisan('rating:backfill')->assertSuccessful();

        // 1 kun chiqim + 30 premium.
        $this->assertSame(31, (int) $shop->ratingPoints()->sum('points'));
        $this->assertSame(0, $shop->ratingPoints()->whereNull('seen_at')->count());
    }
}
