<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Sequentially;

class DeleteAccountFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('currentPassword', PasswordType::class, [
                'mapped' => false,
                'label' => 'Aktualne hasło',
                'attr' => [
                    'autocomplete' => 'current-password',
                ],
                'constraints' => [
                    new Sequentially([
                        new NotBlank(message: 'Podaj aktualne hasło, aby potwierdzić usunięcie konta.'),
                        new UserPassword(message: 'Podane hasło jest nieprawidłowe.'),
                    ]),
                ],
            ])
            ->add('confirmDeletion', CheckboxType::class, [
                'mapped' => false,
                'label' => 'Rozumiem, że usunięcie konta i wszystkich moich danych jest nieodwracalne',
                'constraints' => [
                    new IsTrue(message: 'Potwierdź trwałe usunięcie konta i danych.'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}
