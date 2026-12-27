<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CategoryInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'Podaj nazwę diagnozy.', normalizer: 'trim')]
        #[Assert\Length(max: 100, maxMessage: 'Nazwa może mieć maksymalnie {{ limit }} znaków.')]
        public ?string $name = null,
        #[Assert\NotBlank(message: 'Podaj przedmiot.', normalizer: 'trim')]
        #[Assert\Length(max: 100, maxMessage: 'Przedmiot może mieć maksymalnie {{ limit }} znaków.')]
        public ?string $subject = null,
        #[Assert\NotBlank(message: 'Podaj datę testu.')]
        #[Assert\Date(message: 'Podaj datę w formacie RRRR-MM-DD.')]
        public ?string $testDate = null,
        #[Assert\NotNull(message: 'Podaj maksymalną liczbę punktów.')]
        #[Assert\Range(min: 0.01, max: 999.99, notInRangeMessage: 'Liczba punktów musi być w zakresie od {{ min }} do {{ max }}.')]
        public ?float $maxScore = null,
    ) {
    }
}
