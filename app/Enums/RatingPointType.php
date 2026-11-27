<?php

namespace App\Enums;

/** Reyting balli nima uchun berilgani. */
enum RatingPointType: string
{
    case Premium = 'premium';
    case Production = 'production';
    case Setup = 'setup';

    public function points(): int
    {
        return (int) config('rating.points.' . $this->value, 0);
    }
}
