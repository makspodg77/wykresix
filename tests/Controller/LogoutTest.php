<?php

namespace App\Tests\Controller;

use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;

class LogoutTest extends DatabaseTestCase
{
    public function testStudentNavigatesToAccountScreenAndLogsOut(): void
    {
        $student = $this->createUserWithPassword('maksymilian.p@szkola.pl', UserRole::Student, 'UczenHaslo#2026!');

        $this->client->loginUser($student);
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();

        $this->client->clickLink('Konto');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Konto');
        self::assertSelectorTextContains('.account-email', 'maksymilian.p@szkola.pl');
        self::assertSelectorTextContains('.account-meta', 'Uczeń');

        $this->client->submitForm('Wyloguj');
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/');
        self::assertResponseRedirects('/login');

        $this->client->request('GET', '/account');
        self::assertResponseRedirects('/login');
    }

    public function testTeacherLogsOutFromAccountScreen(): void
    {
        $teacher = $this->createUserWithPassword('nauczyciel@szkola.pl', UserRole::Teacher, 'NauczycielHaslo#2026!');

        $this->client->loginUser($teacher);
        $this->client->request('GET', '/account');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.account-meta', 'Nauczyciel');

        $this->client->submitForm('Wyloguj');
        self::assertResponseRedirects('/login');

        $this->client->request('GET', '/account');
        self::assertResponseRedirects('/login');
    }

    public function testLogoutRejectsInvalidCsrfToken(): void
    {
        $student = $this->createUserWithPassword('csrf@szkola.pl', UserRole::Student, 'UczenHaslo#2026!');

        $this->client->loginUser($student);
        $this->client->request('POST', '/logout', ['_csrf_token' => 'invalid']);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/account');
        self::assertResponseIsSuccessful();
    }
}
