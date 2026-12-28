<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CategoryInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'blank', normalizer: 'trim')]
        #[Assert\Length(max: 100, maxMessage: 'too_long')]
        public ?string $name = null,
        #[Assert\NotBlank(message: 'blank', normalizer: 'trim')]
        #[Assert\Length(max: 100, maxMessage: 'too_long')]
        public ?string $subject = null,
        #[Assert\NotBlank(message: 'blank')]
        #[Assert\Date(message: 'invalid_date')]
        public ?string $testDate = null,
        #[Assert\NotNull(message: 'blank')]
        #[Assert\Range(min: 0.01, max: 999.99, notInRangeMessage: 'out_of_range')]
        public ?float $maxScore = null,
    ) {
    }
}
