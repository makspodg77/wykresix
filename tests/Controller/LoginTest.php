<?php

namespace App\Tests\Controller;

use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class LoginTest extends DatabaseTestCase
{
    private const PASSWORD = 'zaq1@WSXcde3';

    #[DataProvider('provideRoles')]
    public function testUserSeesOwnHomePageAfterLogin(UserRole $role, string $expectedHeading): void
    {
        $this->createUserWithPassword($role);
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
        $this->createUserWithPassword(UserRole::Student);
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
        $this->createUserWithPassword(UserRole::Student);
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

    private function createUserWithPassword(UserRole $role): void
    {
        $user = $this->createUser('uzytkownik@szkola.pl', $role);
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        $this->em->flush();
    }

    private function login(string $email, string $password): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Zaloguj', ['_username' => $email, '_password' => $password]);
    }
}
