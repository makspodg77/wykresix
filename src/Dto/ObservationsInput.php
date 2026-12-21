<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ObservationsInput
{
    /**
     * @param array<int, int|float|null> $observations student id => grade
     */
    public function __construct(
        #[Assert\All(new Assert\Type('numeric'))]
        public array $observations,
    ) {
    }
}
