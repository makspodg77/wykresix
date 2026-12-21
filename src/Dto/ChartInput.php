<?php

namespace App\Dto;

use App\Enum\ChartType;
use Symfony\Component\Validator\Constraints as Assert;

final class ChartInput
{
    public function __construct(
        public int $categoryId,
        #[Assert\NotBlank, Assert\Length(max: 100)]
        public string $name,
        public ChartType $type,
        public bool $showLegend,
        #[Assert\Length(max: 150)]
        public ?string $title = null,
        #[Assert\Length(max: 100)]
        public ?string $xAxisLabel = null,
        #[Assert\Length(max: 100)]
        public ?string $yAxisLabel = null,
    ) {
    }
}
