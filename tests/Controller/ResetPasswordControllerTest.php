<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ResetPasswordControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private UserPasswordHasherInterface $hasher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $connection = $this->em->getConnection();
        $connection->executeStatement('PRAGMA foreign_keys = OFF');
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($this->em->getMetadataFactory()->getAllMetadata());
        $connection->executeStatement('PRAGMA foreign_keys = ON');
    }

    public function testFullForgotPasswordAndSetNewPasswordFlow(): void
    {
        $user = $this->createUser('maksymilian.p@szkola.pl', UserRole::Student, 'StareHaslo#1!');
        $this->em->persist($user);
        $this->em->flush();

        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $this->client->clickLink('Nie pamiętam hasła');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Nie pamiętam hasła');

        $this->client->submitForm('Wyślij link', [
            'reset_password_request_form[email]' => 'Maksymilian.P@Szkola.pl',
        ]);

        self::assertResponseRedirects('/reset-password/check-email');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Sprawdź pocztę');

        self::assertQueuedMessageCount(1, 'async');
        self::consumeQueuedMessages();
        self::assertEmailCount(1);

        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertEmailAddressContains($email, 'To', 'maksymilian.p@szkola.pl');
        self::assertSame('Resetowanie hasła w serwisie Wykresix', $email->getSubject());

        $htmlBody = (string) $email->getHtmlBody();
        self::assertStringContainsString('1 godzinę', $htmlBody);
        self::assertSame(1, preg_match('#https?://[^/]+(/reset-password/reset/[^"\s<]+)#', $htmlBody, $matches));
        $resetPath = $matches[1];

        $this->client->request('GET', $resetPath);
        self::assertResponseRedirects('/reset-password/reset');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Ustaw nowe hasło');

        $this->client->submitForm('Zapisz nowe hasło', [
            'change_password_form[plainPassword][first]' => '12345678',
            'change_password_form[plainPassword][second]' => '12345678',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.field-group--invalid .field-errors', 'Hasło jest zbyt słabe.');

        $this->client->submitForm('Zapisz nowe hasło', [
            'change_password_form[plainPassword][first]' => 'zaq1@WSXcde3',
            'change_password_form[plainPassword][second]' => 'zaq1@WSXcde3',
        ]);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-success', 'Hasło zostało zmienione.');

        $this->client->submitForm('Zaloguj', [
            '_username' => 'maksymilian.p@szkola.pl',
            '_password' => 'zaq1@WSXcde3',
        ]);

        self::assertResponseRedirects('/');

        $this->client->request('GET', $resetPath);
        self::assertResponseRedirects('/reset-password/reset');
        $this->client->followRedirect();
        self::assertResponseRedirects('/reset-password');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-danger', 'Link do resetowania hasła jest nieprawidłowy.');
    }

    public function testResetLinkExpiresAfterOneHour(): void
    {
        $this->em->persist($this->createUser('maksymilian.p@szkola.pl', UserRole::Student, 'StareHaslo#1!'));
        $this->em->flush();

        $this->client->request('GET', '/reset-password');
        $this->client->submitForm('Wyślij link', [
            'reset_password_request_form[email]' => 'maksymilian.p@szkola.pl',
        ]);
        self::consumeQueuedMessages();
        self::assertSame(1, preg_match('#/reset-password/reset/[^"\s<]+#', (string) self::getMailerMessage()->getHtmlBody(), $matches));

        self::mockTime('+61 minutes');

        $this->client->request('GET', $matches[0]);
        $this->client->followRedirect();
        self::assertResponseRedirects('/reset-password');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'Link w Twoim e-mailu wygasł.');
    }

    public function testForgotPasswordRejectsInvalidEmailFormat(): void
    {
        $this->client->request('GET', '/reset-password');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Wyślij link', [
            'reset_password_request_form[email]' => 'niepoprawny-email',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.field-group--invalid .field-errors', 'Podaj prawidłowy adres e-mail.');
    }

    public function testInvalidResetTokenRedirectsBackWithPolishFlashError(): void
    {
        $this->client->request('GET', '/reset-password/reset/nieprawidlowy-token-123');
        self::assertResponseRedirects('/reset-password/reset');
        $this->client->followRedirect();
        self::assertResponseRedirects('/reset-password');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-danger', 'Wystąpił problem podczas potwierdzania prośby o zresetowanie hasła');
    }

    public function testMissingResetTokenRedirectsToForgotPasswordWithPolishMessage(): void
    {
        $this->client->request('GET', '/reset-password/reset');
        self::assertResponseRedirects('/reset-password');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-danger', 'Link do resetowania hasła wygasł lub został już użyty.');
    }

    public function testUnknownEmailShowsSameConfirmationWithoutSendingEmail(): void
    {
        $this->client->request('GET', '/reset-password');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Wyślij link', [
            'reset_password_request_form[email]' => 'nieistniejacy@szkola.pl',
        ]);

        self::assertResponseRedirects('/reset-password/check-email');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Sprawdź pocztę');
        self::assertSelectorTextContains('.info-card', 'Jeśli konto z podanym adresem e-mail istnieje, wysłaliśmy na nie wiadomość z linkiem do ustawienia nowego hasła.');
        self::assertSelectorTextContains('.info-card', '1 godzinę');

        self::assertQueuedMessageCount(0, 'async');
        self::assertEmailCount(0);
    }

    private function createUser(string $email, UserRole $role, string $plainPassword): User
    {
        $now = new \DateTimeImmutable();
        $user = (new User())
            ->setEmail($email)
            ->setRole($role)
            ->setFirstName('Maksymilian')
            ->setLastName('Testowy')
            ->setTermsAcceptedAt($now)
            ->setPrivacyAcceptedAt($now)
            ->setCookiesAcceptedAt($now)
            ->setCreatedAt($now);

        return $user->setPassword($this->hasher->hashPassword($user, $plainPassword));
    }
}
