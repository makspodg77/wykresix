<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class DeleteCategoryInput
{
    public function __construct(
        #[Assert\IsTrue(message: 'not_confirmed')]
        public bool $confirm = false,
    ) {
    }
}
