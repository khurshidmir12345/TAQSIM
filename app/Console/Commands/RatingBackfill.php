<?php

namespace App\Console\Commands;

use App\Enums\RatingPointType;
use App\Models\Production;
use App\Models\Shop;
use App\Models\User;
use App\Services\RatingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reyting ishga tushganda mavjud bizneslarga o'tgan ishi uchun ball beradi:
 * chiqim qilingan har bir kun, to'liq sozlash va hozirgi premium.
 *
 * Takror ishga tushirish xavfsiz — bir xil sabab uchun ball qayta berilmaydi.
 * Berilgan ballar "ko'rilgan" deb belgilanadi: ilovada animatsiya chiqmaydi.
 */
class RatingBackfill extends Command
{
    protected $signature = 'rating:backfill';

    protected $description = 'Mavjud bizneslarga reyting ballarini o\'tgan ishi bo\'yicha beradi';

    public function handle(RatingService $rating): int
    {
        $tz = config('app.business_timezone', 'Asia/Tashkent');
        $now = now();
        $perDay = RatingPointType::Production->points();
        $rows = 0;

        Shop::query()->select('id')->chunkById(200, function ($shops) use (&$rows, $tz, $now, $perDay, $rating) {
            foreach ($shops as $shop) {
                $days = Production::query()
                    ->where('shop_id', $shop->id)
                    ->pluck('created_at')
                    ->map(fn ($at) => $at->copy()->setTimezone($tz)->toDateString())
                    ->unique();

                $insert = $days->map(fn (string $d) => [
                    'id' => (string) Str::uuid7(),
                    'shop_id' => $shop->id,
                    'type' => RatingPointType::Production->value,
                    'points' => $perDay,
                    'ref' => $d,
                    'seen_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->values()->all();

                foreach (array_chunk($insert, 500) as $chunk) {
                    $rows += DB::table('rating_points')->insertOrIgnore($chunk);
                }

                if ($rating->isSetupComplete($shop) && $rating->award($shop, RatingPointType::Setup, 'setup', seen: true)) {
                    $rows++;
                }
            }
        });

        User::query()
            ->where('access_source', 'paid')
            ->where('access_until', '>', $now)
            ->each(function (User $user) use ($rating, &$rows) {
                $ref = 'paid:' . $user->access_until->toDateString();
                foreach ($user->ownedShops()->get() as $shop) {
                    if ($rating->award($shop, RatingPointType::Premium, $ref, seen: true)) {
                        $rows++;
                    }
                }
            });

        $this->info("Berilgan ball yozuvlari: {$rows}");

        return self::SUCCESS;
    }
}
