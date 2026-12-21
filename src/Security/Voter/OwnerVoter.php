<?php

namespace App\Security\Voter;

use App\Entity\Category;
use App\Entity\Chart;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Category|Chart>
 */
final class OwnerVoter extends Voter
{
    public const OWNER = 'OWNER';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::OWNER === $attribute && ($subject instanceof Category || $subject instanceof Chart);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $category = $subject instanceof Chart ? $subject->getCategory() : $subject;

        return $category->getUser() === $token->getUser();
    }
}
