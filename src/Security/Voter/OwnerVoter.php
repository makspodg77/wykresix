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
    public const VIEW = 'VIEW';
    public const RATE = 'RATE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return (self::OWNER === $attribute && ($subject instanceof Category || $subject instanceof Chart))
            || (\in_array($attribute, [self::VIEW, self::RATE], true) && $subject instanceof Category);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $category = $subject instanceof Chart ? $subject->getCategory() : $subject;

        if (self::RATE !== $attribute && $category->getUser() === $token->getUser()) {
            return true;
        }

        return self::OWNER !== $attribute
            && $category->getObservations()->exists(static fn ($key, $observation) => $observation->getUser() === $token->getUser());
    }
}
