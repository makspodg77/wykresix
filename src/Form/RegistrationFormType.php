<?php

namespace App\Form;

use App\Entity\User;
use App\Enum\UserRole;
use App\Validator\StrongPassword;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;

class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('role', EnumType::class, [
                'class' => UserRole::class,
                'choices' => [UserRole::Student, UserRole::Teacher],
                'choice_label' => static fn (UserRole $role): string => match ($role) {
                    UserRole::Student => 'Dziecko (uczeń)',
                    UserRole::Teacher => 'Nauczyciel',
                },
                'expanded' => true,
                'label' => 'Typ konta',
                'getter' => static fn (User $user): ?UserRole => $user->getRole(),
                'setter' => static function (User $user, ?UserRole $role): void {
                    if (null !== $role) {
                        $user->setRole($role);
                    }
                },
                'constraints' => [
                    new NotNull(message: 'Wybierz typ konta.'),
                ],
            ])
            ->add('firstName', TextType::class, [
                'label' => 'Imię',
                'attr' => [
                    'autocomplete' => 'given-name',
                    'placeholder' => 'np. Jan',
                ],
                'getter' => static fn (User $user): ?string => $user->getFirstName(),
                'setter' => static function (User $user, ?string $value): void {
                    $user->setFirstName(trim((string) $value));
                },
                'constraints' => [
                    new NotBlank(message: 'Podaj imię.'),
                    new Length(
                        max: 50,
                        maxMessage: 'Imię może mieć maksymalnie {{ limit }} znaków.',
                    ),
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Nazwisko',
                'attr' => [
                    'autocomplete' => 'family-name',
                    'placeholder' => 'np. Kowalski',
                ],
                'getter' => static fn (User $user): ?string => $user->getLastName(),
                'setter' => static function (User $user, ?string $value): void {
                    $user->setLastName(trim((string) $value));
                },
                'constraints' => [
                    new NotBlank(message: 'Podaj nazwisko.'),
                    new Length(
                        max: 50,
                        maxMessage: 'Nazwisko może mieć maksymalnie {{ limit }} znaków.',
                    ),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Login (e-mail)',
                'attr' => [
                    'autocomplete' => 'email',
                    'placeholder' => 'imie.nazwisko@szkola.pl',
                    'autocapitalize' => 'none',
                    'spellcheck' => 'false',
                ],
                'getter' => static fn (User $user): ?string => $user->getEmail(),
                'setter' => static function (User $user, ?string $value): void {
                    $user->setEmail(mb_strtolower(trim((string) $value)));
                },
                'constraints' => [
                    new NotBlank(message: 'Podaj adres e-mail.'),
                    new Email(message: 'Podaj prawidłowy adres e-mail.'),
                    new Length(
                        max: 180,
                        maxMessage: 'Adres e-mail może mieć maksymalnie {{ limit }} znaków.',
                    ),
                ],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'options' => [
                    'attr' => [
                        'autocomplete' => 'new-password',
                    ],
                ],
                'first_options' => [
                    'label' => 'Hasło',
                    'help' => 'Co najmniej 8 znaków, w tym mała i wielka litera oraz cyfra lub znak specjalny.',
                    'constraints' => [
                        new StrongPassword(),
                    ],
                ],
                'second_options' => [
                    'label' => 'Powtórz hasło',
                ],
                'invalid_message' => 'Podane hasła muszą być identyczne.',
            ])
            ->add('acceptTerms', CheckboxType::class, [
                'mapped' => false,
                'label' => 'Akceptuję regulamin serwisu',
                'constraints' => [
                    new IsTrue(message: 'Zaakceptuj regulamin serwisu.'),
                ],
            ])
            ->add('acceptPrivacy', CheckboxType::class, [
                'mapped' => false,
                'label' => 'Akceptuję politykę prywatności',
                'constraints' => [
                    new IsTrue(message: 'Zaakceptuj politykę prywatności.'),
                ],
            ])
            ->add('acceptCookies', CheckboxType::class, [
                'mapped' => false,
                'label' => 'Akceptuję wykorzystanie niezbędnych plików cookies',
                'constraints' => [
                    new IsTrue(message: 'Zaakceptuj politykę plików cookies.'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
