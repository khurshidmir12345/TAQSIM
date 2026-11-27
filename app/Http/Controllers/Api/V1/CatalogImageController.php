<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BreadCategoryResource;
use App\Http\Resources\IngredientResource;
use App\Models\BreadCategory;
use App\Models\Ingredient;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Mahsulot va xom ashyo rasmlari (ruxsat — marshrutdagi `shop.perm`). */
class CatalogImageController extends Controller
{
    /** POST /v1/shops/{shop}/bread-categories/{breadCategory}/image */
    public function uploadProduct(Request $request, Shop $shop, BreadCategory $breadCategory): JsonResponse
    {
        $this->store($request, $shop, $breadCategory, 'products');

        return $this->success(['bread_category' => new BreadCategoryResource($breadCategory->refresh())]);
    }

    /** DELETE /v1/shops/{shop}/bread-categories/{breadCategory}/image */
    public function deleteProduct(Shop $shop, BreadCategory $breadCategory): JsonResponse
    {
        $this->forget($shop, $breadCategory);

        return $this->success(['bread_category' => new BreadCategoryResource($breadCategory->refresh())]);
    }

    /** POST /v1/shops/{shop}/ingredients/{ingredient}/image */
    public function uploadIngredient(Request $request, Shop $shop, Ingredient $ingredient): JsonResponse
    {
        $this->store($request, $shop, $ingredient, 'ingredients');

        return $this->success(['ingredient' => new IngredientResource($ingredient->refresh())]);
    }

    /** DELETE /v1/shops/{shop}/ingredients/{ingredient}/image */
    public function deleteIngredient(Shop $shop, Ingredient $ingredient): JsonResponse
    {
        $this->forget($shop, $ingredient);

        return $this->success(['ingredient' => new IngredientResource($ingredient->refresh())]);
    }

    private function store(Request $request, Shop $shop, Model $model, string $dir): void
    {
        $this->ensureBelongs($shop, $model);

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($model->image_path) {
            Storage::disk('public')->delete($model->image_path);
        }
        $model->update(['image_path' => $request->file('image')->store($dir, 'public')]);
    }

    private function forget(Shop $shop, Model $model): void
    {
        $this->ensureBelongs($shop, $model);

        if ($model->image_path) {
            Storage::disk('public')->delete($model->image_path);
            $model->update(['image_path' => null]);
        }
    }

    private function ensureBelongs(Shop $shop, Model $model): void
    {
        if ($model->shop_id !== $shop->id) {
            abort(404);
        }
    }
}
