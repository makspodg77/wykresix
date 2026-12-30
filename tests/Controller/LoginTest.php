<?php

namespace App\Tests\Controller;

use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class LoginTest extends DatabaseTestCase
{
    public function testLoginShowsExpiredSessionMessage(): void
    {
        $this->client->request('GET', '/login?session_expired=1');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[role="alert"]', 'Sesja wygasła. Zaloguj się ponownie.');
    }

    private const PASSWORD = 'zaq1@WSXcde3';

    #[DataProvider('provideRoles')]
    public function testUserSeesOwnHomePageAfterLogin(UserRole $role, string $expectedHeading): void
    {
        $this->createUserWithPassword('uzytkownik@szkola.pl', $role, self::PASSWORD);
        $this->login('uzytkownik@szkola.pl', self::PASSWORD);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', $expectedHeading);
    }

    public static function provideRoles(): iterable
    {
        yield 'teacher' => [UserRole::Teacher, 'Panel nauczyciela'];
        yield 'student' => [UserRole::Student, 'Panel ucznia'];
    }

    #[DataProvider('provideWrongCredentials')]
    public function testWrongCredentialsShowTheSameMessage(string $email, string $password): void
    {
        $this->createUserWithPassword('uzytkownik@szkola.pl', UserRole::Student, self::PASSWORD);
        $this->login($email, $password);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextSame('.alert-danger', 'Nieprawidłowy login (e-mail) lub hasło.');
    }

    public static function provideWrongCredentials(): iterable
    {
        yield 'wrong password' => ['uzytkownik@szkola.pl', 'ZleHaslo#999!'];
        yield 'unknown email' => ['nieznany@szkola.pl', self::PASSWORD];
    }

    public function testLoginRejectsInvalidCsrfToken(): void
    {
        $this->createUserWithPassword('uzytkownik@szkola.pl', UserRole::Student, self::PASSWORD);
        $this->client->request('POST', '/login', [
            '_username' => 'uzytkownik@szkola.pl',
            '_password' => self::PASSWORD,
            '_csrf_token' => 'invalid',
        ]);

        $this->client->request('GET', '/');
        self::assertResponseRedirects('/login');
    }

    #[DataProvider('provideProtectedPages')]
    public function testPageRequiresLogin(string $method, string $path): void
    {
        $this->client->request($method, $path);

        self::assertResponseRedirects('/login');
    }

    public static function provideProtectedPages(): iterable
    {
        yield 'home' => ['GET', '/'];
        yield 'account' => ['GET', '/account'];
        yield 'new category' => ['GET', '/categories/new'];
        yield 'new chart' => ['POST', '/charts'];
    }

    #[DataProvider('providePublicPages')]
    public function testPageIsPublic(string $path): void
    {
        $this->client->request('GET', $path);

        self::assertResponseIsSuccessful();
    }

    public static function providePublicPages(): iterable
    {
        yield 'login' => ['/login'];
        yield 'registration' => ['/register'];
        yield 'password reset' => ['/reset-password'];
        yield 'terms' => ['/terms'];
        yield 'privacy' => ['/privacy'];
        yield 'cookies' => ['/privacy/cookies'];
    }

    public function testLoginIsCaseInsensitive(): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Załóż konto', [
            'registration_form[role]' => 'STUDENT',
            'registration_form[firstName]' => 'Maksymilian',
            'registration_form[lastName]' => 'Testowy',
            'registration_form[email]' => 'maksymilian.p@szkola.pl',
            'registration_form[plainPassword][first]' => 'zaq1@WSXcde3',
            'registration_form[plainPassword][second]' => 'zaq1@WSXcde3',
            'registration_form[acceptTerms]' => true,
            'registration_form[acceptPrivacy]' => true,
            'registration_form[acceptCookies]' => true,
        ]);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        $this->client->clickLink('Konto');
        $this->client->submitForm('Wyloguj');
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();

        $this->client->submitForm('Zaloguj', [
            '_username' => 'MAKSYMILIAN.P@SZKOLA.PL',
            '_password' => 'zaq1@WSXcde3',
        ]);

        self::assertResponseRedirects('/');
    }

    private function login(string $email, string $password): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Zaloguj', ['_username' => $email, '_password' => $password]);
    }
}
