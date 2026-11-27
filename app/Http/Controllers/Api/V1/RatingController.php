<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RatingPointType;
use App\Enums\ShopUserType;
use App\Http\Controllers\Controller;
use App\Models\RatingPoint;
use App\Models\Shop;
use App\Services\RatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Biznes reytingi. Ro'yxatda faqat premium bizneslar; ball esa hammaga
 * yig'iladi — premium bo'lmagan biznes o'z balini ko'radi, lekin o'rni yo'q.
 */
class RatingController extends Controller
{
    public function __construct(private readonly RatingService $rating) {}

    /** GET /v1/shops/{shop}/rating */
    public function index(Request $request, Shop $shop): JsonResponse
    {
        $this->member($request, $shop);

        $standings = $this->rating->standings();
        $mine = $standings->firstWhere('id', $shop->id);
        $limit = (int) config('rating.leaderboard_limit', 100);

        return $this->success([
            'me' => [
                'shop_id' => $shop->id,
                'name' => $shop->name,
                'image_url' => $shop->imageUrl(),
                'points' => $mine?->points ?? $this->rating->totalFor($shop),
                'rank' => $mine?->rank,
                'is_premium' => $mine !== null,
                'total' => $standings->count(),
                'unseen' => $this->unseenQuery($shop)->count(),
            ],
            'leaders' => $standings->take($limit)->map(fn (Shop $s) => [
                'rank' => $s->rank,
                'shop_id' => $s->id,
                'name' => $s->name,
                'image_url' => $s->imageUrl(),
                'points' => $s->points,
                'is_me' => $s->id === $shop->id,
            ])->values(),
            'rules' => collect(RatingPointType::cases())
                ->mapWithKeys(fn (RatingPointType $t) => [$t->value => $t->points()]),
        ]);
    }

    /** GET /v1/shops/{shop}/rating/businesses/{target} */
    public function business(Request $request, Shop $shop, Shop $target): JsonResponse
    {
        $this->member($request, $shop);

        $standings = $this->rating->standings();
        $entry = $standings->firstWhere('id', $target->id);
        if ($entry === null && $target->id !== $shop->id) {
            abort(404);
        }

        $data = [
            'shop_id' => $target->id,
            'name' => $target->name,
            'image_url' => $target->imageUrl(),
            'points' => $entry?->points ?? $this->rating->totalFor($target),
            'rank' => $entry?->rank,
            'business_type' => $target->businessType?->name_uz,
            'phone' => null,
            'location' => null,
            'products' => [],
        ];

        if ($target->rating_show_phone) {
            // Egasining SMS bilan tasdiqlangan raqami.
            $data['phone'] = $target->owner()?->phone ?: $target->phone;
        }

        if ($target->rating_show_location && $target->latitude && $target->longitude) {
            $data['location'] = [
                'latitude' => (float) $target->latitude,
                'longitude' => (float) $target->longitude,
                'address' => $target->address,
            ];
        }

        if ($target->rating_show_products) {
            $data['products'] = $target->breadCategories()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'image_url' => $p->image_path ? Storage::disk('public')->url($p->image_path) : null,
                ])->values();
        }

        return $this->success(['business' => $data]);
    }

    /** GET /v1/shops/{shop}/rating/history */
    public function history(Request $request, Shop $shop): JsonResponse
    {
        $this->member($request, $shop);

        $page = $shop->ratingPoints()->latest()->paginate(30);

        return $this->success([
            'items' => collect($page->items())->map(fn (RatingPoint $p) => $this->point($p))->values(),
            'total' => $this->rating->totalFor($shop),
            // Turlar bo'yicha jami: {"production": 25, "setup": 3, ...}
            'breakdown' => $shop->ratingPoints()
                ->selectRaw('type, SUM(points) as total')
                ->groupBy('type')
                ->pluck('total', 'type')
                ->map(fn ($v) => (int) $v),
            'has_more' => $page->hasMorePages(),
        ]);
    }

    /** GET /v1/shops/{shop}/rating/unseen — animatsiya uchun yangi ballar. */
    public function unseen(Request $request, Shop $shop): JsonResponse
    {
        $this->member($request, $shop);

        return $this->success([
            'items' => $this->unseenQuery($shop)->oldest()->limit(20)->get()
                ->map(fn (RatingPoint $p) => $this->point($p))->values(),
            'total' => $this->rating->totalFor($shop),
        ]);
    }

    /** POST /v1/shops/{shop}/rating/seen */
    public function markSeen(Request $request, Shop $shop): JsonResponse
    {
        $this->member($request, $shop);

        $data = $request->validate([
            'ids' => ['nullable', 'array', 'max:100'],
            'ids.*' => ['uuid'],
        ]);

        $q = $this->unseenQuery($shop);
        if (! empty($data['ids'])) {
            $q->whereIn('id', $data['ids']);
        }
        $q->update(['seen_at' => now()]);

        return $this->success();
    }

    /** GET /v1/shops/{shop}/rating/settings */
    public function settings(Request $request, Shop $shop): JsonResponse
    {
        $this->member($request, $shop);

        return $this->success(['settings' => $this->settingsPayload($shop)]);
    }

    /** PUT /v1/shops/{shop}/rating/settings — faqat egasi. */
    public function updateSettings(Request $request, Shop $shop): JsonResponse
    {
        $this->member($request, $shop, ownerOnly: true);

        $data = $request->validate([
            'show_phone' => ['sometimes', 'boolean'],
            'show_products' => ['sometimes', 'boolean'],
            'show_location' => ['sometimes', 'boolean'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $map = [
            'show_phone' => 'rating_show_phone',
            'show_products' => 'rating_show_products',
            'show_location' => 'rating_show_location',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
            'address' => 'address',
        ];
        // Telefon — egasining tasdiqlangan raqami. Email/Google bilan kirgan
        // egada raqam bo'lmasa, avval profilga ulashi kerak.
        if (! empty($data['show_phone']) && empty($shop->owner()?->phone)) {
            abort(422, __('api.rating.phone_required'));
        }

        $update = [];
        foreach ($map as $in => $column) {
            if (array_key_exists($in, $data)) {
                $update[$column] = $data[$in];
            }
        }
        $shop->update($update);

        return $this->success(['settings' => $this->settingsPayload($shop->refresh())], __('api.updated'));
    }

    /** POST /v1/shops/{shop}/image — faqat egasi. */
    public function uploadShopImage(Request $request, Shop $shop): JsonResponse
    {
        $this->member($request, $shop, ownerOnly: true);

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($shop->image_path) {
            Storage::disk('public')->delete($shop->image_path);
        }
        $shop->update(['image_path' => $request->file('image')->store('shops', 'public')]);

        return $this->success(['image_url' => $shop->imageUrl()]);
    }

    /** DELETE /v1/shops/{shop}/image — faqat egasi. */
    public function deleteShopImage(Request $request, Shop $shop): JsonResponse
    {
        $this->member($request, $shop, ownerOnly: true);

        if ($shop->image_path) {
            Storage::disk('public')->delete($shop->image_path);
            $shop->update(['image_path' => null]);
        }

        return $this->success(['image_url' => null]);
    }

    private function settingsPayload(Shop $shop): array
    {
        return [
            'show_phone' => (bool) $shop->rating_show_phone,
            'show_products' => (bool) $shop->rating_show_products,
            'show_location' => (bool) $shop->rating_show_location,
            'phone' => $shop->owner()?->phone,
            'image_url' => $shop->imageUrl(),
            'location' => $shop->latitude && $shop->longitude ? [
                'latitude' => (float) $shop->latitude,
                'longitude' => (float) $shop->longitude,
                'address' => $shop->address,
            ] : null,
        ];
    }

    private function point(RatingPoint $p): array
    {
        return [
            'id' => $p->id,
            'type' => $p->type->value,
            'points' => $p->points,
            'ref' => $p->ref,
            'created_at' => $p->created_at,
        ];
    }

    private function unseenQuery(Shop $shop)
    {
        return $shop->ratingPoints()->whereNull('seen_at');
    }

    private function member(Request $request, Shop $shop, bool $ownerOnly = false): void
    {
        $pivot = $request->user()->userShops()->where('shop_id', $shop->id)->first();

        if (! $pivot) {
            abort(403, __('api.errors.forbidden_shop'));
        }

        if ($ownerOnly && $pivot->user_type !== ShopUserType::Owner) {
            abort(403, __('api.errors.forbidden_owner_only'));
        }
    }
}
