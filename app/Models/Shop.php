<?php

namespace App\Models;

use App\Enums\ShopUserType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Shop extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $fillable = [
        'business_type_id',
        'currency_id',
        'name',
        'slug',
        'description',
        'address',
        'phone',
        'latitude',
        'longitude',
        'is_active',
        'cash_track_production',
        'production_without_recipe',
        'inventory_started_at',
        'cash_track_returns',
        'cash_track_outlet_payments',
        'image_path',
        'rating_show_phone',
        'rating_show_products',
        'rating_show_location',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'cash_track_production' => 'boolean',
            'production_without_recipe' => 'boolean',
            'inventory_started_at' => 'datetime',
            'rating_show_phone' => 'boolean',
            'rating_show_products' => 'boolean',
            'rating_show_location' => 'boolean',
            'cash_track_returns' => 'boolean',
            'cash_track_outlet_payments' => 'boolean',
            'latitude'  => 'float',
            'longitude' => 'float',
        ];
    }

    public function businessType(): BelongsTo
    {
        return $this->belongsTo(BusinessType::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function measurementUnits(): BelongsToMany
    {
        return $this->belongsToMany(MeasurementUnit::class, 'shop_measurement_units')
            ->withTimestamps();
    }

    public function customBusinessType(): HasOne
    {
        return $this->hasOne(CustomBusinessType::class);
    }

    public function userShops(): HasMany
    {
        return $this->hasMany(UserShop::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_shops')
            ->using(UserShop::class)
            ->withPivot('user_type')
            ->withTimestamps();
    }

    /**
     * Do'kon egasi (owner). Limit/billing hisob-kitoblari doim egaga bog'lanadi —
     * xodim (seller) egasining hisobi ichida ishlaydi.
     */
    public function owner(): ?User
    {
        return $this->users()
            ->wherePivot('user_type', ShopUserType::Owner->value)
            ->first();
    }

    public function breadCategories(): HasMany
    {
        return $this->hasMany(BreadCategory::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    public function ratingPoints(): HasMany
    {
        return $this->hasMany(RatingPoint::class);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function ingredientMovements(): HasMany
    {
        return $this->hasMany(IngredientMovement::class);
    }

    /**
     * Shu chiqimning xom ashyosi ombordan yechiladimi (va puli kassaga
     * yozilmaydimi): ombor yuritila boshlangandan keyin yaratilgan bo'lsa.
     */
    public function tracksInventoryFor(Production $production): bool
    {
        $start = $this->inventory_started_at;
        if ($start === null || $production->recipe_id === null) {
            return false;
        }

        return ($production->created_at ?? now())->greaterThanOrEqualTo($start);
    }

    public function breadReturns(): HasMany
    {
        return $this->hasMany(BreadReturn::class);
    }

    public function cashTransactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function expenseCategories(): HasMany
    {
        return $this->hasMany(ExpenseCategory::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function customerOrders(): HasMany
    {
        return $this->hasMany(CustomerOrder::class);
    }

    public function outlets(): HasMany
    {
        return $this->hasMany(Outlet::class);
    }

    public function outletEntries(): HasMany
    {
        return $this->hasMany(OutletEntry::class);
    }
}
