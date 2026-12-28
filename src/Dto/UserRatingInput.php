<?php

namespace App\Dto;

use App\Enum\Rating;

final class UserRatingInput
{
    public function __construct(
        public Rating $rating,
    ) {
    }
}
