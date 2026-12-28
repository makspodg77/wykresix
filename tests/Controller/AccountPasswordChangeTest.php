<?php

namespace App\Tests\Controller;

use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;

class AccountPasswordChangeTest extends DatabaseTestCase
{
    public function testLoggedInUserCanChangePasswordAndLoginWithNewPassword(): void
    {
        $user = $this->createUserWithPassword('maksymilian.p@szkola.pl', UserRole::Student, 'StareHaslo#1!');

        $this->client->loginUser($user);
        $this->client->request('GET', '/account');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Zapisz nowe hasło', [
            'change_password_form[currentPassword]' => 'StareHaslo#1!',
            'change_password_form[plainPassword][first]' => 'zaq1@WSXcde3',
            'change_password_form[plainPassword][second]' => 'zaq1@WSXcde3',
        ]);

        self::assertResponseRedirects('/account');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-success', 'Hasło zostało zmienione.');

        $this->client->submitForm('Wyloguj');
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();

        $this->client->submitForm('Zaloguj', [
            '_username' => 'maksymilian.p@szkola.pl',
            '_password' => 'StareHaslo#1!',
        ]);
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorExists('.alert-danger');

        $this->client->submitForm('Zaloguj', [
            '_username' => 'maksymilian.p@szkola.pl',
            '_password' => 'zaq1@WSXcde3',
        ]);
        self::assertResponseRedirects('/');
    }

    public function testChangePasswordRejectsWrongCurrentPassword(): void
    {
        $user = $this->createUserWithPassword('wrong@szkola.pl', UserRole::Student, 'StareHaslo#1!');

        $this->client->loginUser($user);
        $this->client->request('GET', '/account');

        $this->client->submitForm('Zapisz nowe hasło', [
            'change_password_form[currentPassword]' => 'ZleHaslo#999!',
            'change_password_form[plainPassword][first]' => 'zaq1@WSXcde3',
            'change_password_form[plainPassword][second]' => 'zaq1@WSXcde3',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.field-group--invalid .field-errors', 'Podane aktualne hasło jest nieprawidłowe.');
    }

    public function testChangePasswordRejectsWeakNewPassword(): void
    {
        $user = $this->createUserWithPassword('weak@szkola.pl', UserRole::Student, 'StareHaslo#1!');

        $this->client->loginUser($user);
        $this->client->request('GET', '/account');

        $this->client->submitForm('Zapisz nowe hasło', [
            'change_password_form[currentPassword]' => 'StareHaslo#1!',
            'change_password_form[plainPassword][first]' => 'Haslo123!',
            'change_password_form[plainPassword][second]' => 'Haslo123!',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.field-group--invalid .field-errors', 'mniej popularne hasło');
    }

    public function testChangePasswordRejectsReusingCurrentPassword(): void
    {
        $user = $this->createUserWithPassword('reuse@szkola.pl', UserRole::Student, 'StareHaslo#1!');

        $this->client->loginUser($user);
        $this->client->request('GET', '/account');

        $this->client->submitForm('Zapisz nowe hasło', [
            'change_password_form[currentPassword]' => 'StareHaslo#1!',
            'change_password_form[plainPassword][first]' => 'StareHaslo#1!',
            'change_password_form[plainPassword][second]' => 'StareHaslo#1!',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.field-group--invalid .field-errors', 'Nowe hasło musi różnić się od aktualnego hasła.');
    }

    public function testChangePasswordRejectsDifferentPasswords(): void
    {
        $user = $this->createUserWithPassword('different@szkola.pl', UserRole::Student, 'StareHaslo#1!');

        $this->client->loginUser($user);
        $this->client->request('GET', '/account');

        $this->client->submitForm('Zapisz nowe hasło', [
            'change_password_form[currentPassword]' => 'StareHaslo#1!',
            'change_password_form[plainPassword][first]' => 'zaq1@WSXcde3',
            'change_password_form[plainPassword][second]' => 'zaq1@WSXcde4',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.field-errors', 'Podane hasła muszą być identyczne.');
    }
}
