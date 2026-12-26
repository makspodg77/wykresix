<?php

namespace App\Form;

use App\Validator\StrongPassword;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Sequentially;

class ChangePasswordFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['require_current_password']) {
            $builder->add('currentPassword', PasswordType::class, [
                'mapped' => false,
                'label' => 'Aktualne hasło',
                'attr' => [
                    'autocomplete' => 'current-password',
                ],
                'constraints' => [
                    new Sequentially([
                        new NotBlank(message: 'Podaj aktualne hasło.'),
                        new UserPassword(message: 'Podane aktualne hasło jest nieprawidłowe.'),
                    ]),
                ],
            ]);
        }

        $builder
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'options' => [
                    'attr' => [
                        'autocomplete' => 'new-password',
                    ],
                ],
                'first_options' => [
                    'label' => 'Nowe hasło',
                    'help' => 'Co najmniej 8 znaków, w tym mała i wielka litera oraz cyfra lub znak specjalny.',
                    'constraints' => [
                        new StrongPassword(
                            blankMessage: 'Podaj nowe hasło.',
                            userEmail: $options['user_email'],
                        ),
                    ],
                ],
                'second_options' => [
                    'label' => 'Powtórz nowe hasło',
                ],
                'invalid_message' => 'Podane hasła muszą być identyczne.',
                'mapped' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'user_email' => null,
            'require_current_password' => false,
        ]);
        $resolver->setAllowedTypes('user_email', ['null', 'string']);
        $resolver->setAllowedTypes('require_current_password', ['bool']);
    }
}
