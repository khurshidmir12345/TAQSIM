<?php

namespace App\Enums;

/** Reyting balli nima uchun berilgani. */
enum RatingPointType: string
{
    case Premium = 'premium';
    case Production = 'production';
    case Setup = 'setup';

    /**
     * Standart qiymatlar shu yerda ham turadi: deploy paytida eski config
     * keshi `rating.php` ni bilmasa ham ball to'g'ri beriladi.
     */
    public function points(): int
    {
        $default = match ($this) {
            self::Premium => 30,
            self::Production => 1,
            self::Setup => 3,
        };

        return (int) config('rating.points.' . $this->value, $default);
    }
}
