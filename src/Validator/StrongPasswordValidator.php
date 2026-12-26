<?php

namespace App\Validator;

use App\Entity\User;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

class StrongPasswordValidator extends ConstraintValidator
{
    private const COMMON_WEAK_BASES = [
        'haslo',
        'hasło',
        'password',
        'passwd',
        'qwerty',
        'qwertz',
        'azerty',
        'admin',
        'administrator',
        'root',
        'user',
        'login',
        'test',
        'welcome',
        'letmein',
        'wykresix',
        'szkola',
        'szkoła',
        'uczen',
        'uczeń',
        'nauczyciel',
        'polska',
        'abcdef',
        'abcdefg',
        'abcdefgh',
    ];

    public function validate(#[\SensitiveParameter] mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof StrongPassword) {
            throw new UnexpectedTypeException($constraint, StrongPassword::class);
        }

        if (null === $value || '' === $value) {
            $this->context->buildViolation($constraint->blankMessage)->addViolation();

            return;
        }

        if (!\is_string($value) && !$value instanceof \Stringable) {
            throw new UnexpectedValueException($value, 'string');
        }

        $password = (string) $value;

        if (mb_strlen($password) < $constraint->minLength) {
            $this->context->buildViolation('Hasło musi mieć co najmniej {{ limit }} znaków.')
                ->setParameter('{{ limit }}', (string) $constraint->minLength)
                ->addViolation();

            return;
        }

        if (\strlen($password) > 4096) {
            $this->context->buildViolation('Hasło jest zbyt długie.')->addViolation();

            return;
        }

        if (1 !== preg_match('/\p{Ll}/u', $password)
            || 1 !== preg_match('/\p{Lu}/u', $password)
            || 1 !== preg_match('/[\d\P{L}]/u', $password)) {
            $this->context->buildViolation('Hasło jest zbyt słabe. Użyj małej i wielkiej litery oraz cyfry lub znaku specjalnego.')
                ->addViolation();

            return;
        }

        if (1 === preg_match('/(\X)\1{3,}/u', $password)
            || \count(array_unique(mb_str_split($password))) < 4) {
            $this->context->buildViolation('Hasło jest zbyt słabe. Unikaj powtarzania tych samych znaków.')
                ->addViolation();

            return;
        }

        $lower = mb_strtolower($password);
        $base = trim($lower, "0123456789!@#$%^&*()-_=+[]{};:'\",.<>/?\\|`~ ");
        if (\in_array($base, self::COMMON_WEAK_BASES, true)) {
            $this->context->buildViolation('Hasło jest zbyt słabe. Wybierz mniej popularne hasło.')
                ->addViolation();

            return;
        }

        $email = $this->resolveUserEmail($constraint);
        if (null !== $email && str_contains($email, '@')) {
            $localPart = mb_strtolower(explode('@', $email, 2)[0]);
            if (mb_strlen($localPart) >= 3 && str_contains($lower, $localPart)) {
                $this->context->buildViolation('Hasło jest zbyt słabe. Nie używaj w nim swojego loginu e-mail.')
                    ->addViolation();
            }
        }
    }

    private function resolveUserEmail(StrongPassword $constraint): ?string
    {
        if (null !== $constraint->userEmail && '' !== $constraint->userEmail) {
            return $constraint->userEmail;
        }

        $root = $this->context->getRoot();
        if ($root instanceof FormInterface) {
            $data = $root->getData();
            if ($data instanceof User) {
                return $data->getEmail();
            }
        }

        $object = $this->context->getObject();
        if ($object instanceof User) {
            return $object->getEmail();
        }

        return null;
    }
}
