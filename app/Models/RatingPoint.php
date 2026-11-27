<?php

namespace App\Models;

use App\Enums\RatingPointType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RatingPoint extends Model
{
    use HasUuids;

    protected $fillable = ['shop_id', 'type', 'points', 'ref', 'seen_at'];

    protected function casts(): array
    {
        return [
            'type' => RatingPointType::class,
            'points' => 'integer',
            'seen_at' => 'datetime',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
