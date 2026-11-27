<?php

namespace App\Services;

use App\Enums\RatingPointType;
use App\Enums\ShopUserType;
use App\Models\Production;
use App\Models\RatingPoint;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;

/**
 * Biznes reytingi: ball berish va reyting jadvali.
 *
 * Ball hamma bizneslarga yig'iladi, lekin reyting ro'yxatida faqat egasi
 * premium (pullik) obunada bo'lgan bizneslar ko'rinadi.
 */
class RatingService
{
    /** Bir xil sabab (`type` + `ref`) uchun ball faqat bir marta beriladi. */
    public function award(Shop $shop, RatingPointType $type, string $ref, bool $seen = false): ?RatingPoint
    {
        $exists = RatingPoint::query()
            ->where('shop_id', $shop->id)
            ->where('type', $type->value)
            ->where('ref', $ref)
            ->exists();

        if ($exists || $type->points() <= 0) {
            return null;
        }

        try {
            return RatingPoint::create([
                'shop_id' => $shop->id,
                'type' => $type,
                'points' => $type->points(),
                'ref' => $ref,
                'seen_at' => $seen ? now() : null,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    /** Mahsulot chiqargan kun uchun — kuniga bir marta (yozilgan kun bo'yicha). */
    public function onProduction(Production $production): void
    {
        $shop = $production->shop;
        if ($shop === null) {
            return;
        }

        $this->award($shop, RatingPointType::Production, $this->today());
    }

    /** Mahsulot, xom ashyo va retsept — hammasi bor bo'lsa, sozlash balli. */
    public function checkSetup(?Shop $shop): void
    {
        if ($shop === null || ! $this->isSetupComplete($shop)) {
            return;
        }

        $this->award($shop, RatingPointType::Setup, 'setup');
    }

    public function isSetupComplete(Shop $shop): bool
    {
        return $shop->breadCategories()->exists()
            && $shop->ingredients()->exists()
            && $shop->recipes()->exists();
    }

    /** Admin premium ochganda — egasining har bir biznesiga, har muddat uchun bir marta. */
    public function onAccessChanged(User $user): void
    {
        if ($user->accessStatus() !== 'paid') {
            return;
        }

        $ref = 'paid:' . $user->access_until->toDateString();
        foreach ($user->ownedShops()->get() as $shop) {
            $this->award($shop, RatingPointType::Premium, $ref);
        }
    }

    public function totalFor(Shop $shop): int
    {
        return (int) $shop->ratingPoints()->sum('points');
    }

    /** Egasi premium obunada bo'lgan bizneslar. */
    public function premiumShops(): Builder
    {
        return Shop::query()->whereHas('users', fn (Builder $q) => $q
            ->where('user_shops.user_type', ShopUserType::Owner->value)
            ->where('users.access_source', 'paid')
            ->where('users.access_until', '>', now()));
    }

    public function isPremium(Shop $shop): bool
    {
        return $this->premiumShops()->whereKey($shop->id)->exists();
    }

    /**
     * Reyting tartibi: ko'p ball birinchi, teng bo'lsa — oldinroq qo'shilgan.
     *
     * @return Collection<int, Shop> `points` va `rank` maydonlari bilan
     */
    public function standings(): Collection
    {
        return $this->premiumShops()
            ->withSum('ratingPoints as points', 'points')
            ->get()
            ->sortBy([
                fn (Shop $a, Shop $b) => (int) $b->points <=> (int) $a->points,
                fn (Shop $a, Shop $b) => $a->created_at <=> $b->created_at,
            ])
            ->values()
            ->each(function (Shop $shop, int $i): void {
                $shop->points = (int) $shop->points;
                $shop->rank = $i + 1;
            });
    }

    private function today(): string
    {
        return now(config('app.business_timezone', 'Asia/Tashkent'))->toDateString();
    }
}
