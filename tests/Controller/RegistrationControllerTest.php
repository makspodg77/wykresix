<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RegistrationControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $connection = $this->em->getConnection();
        $connection->executeStatement('PRAGMA foreign_keys = OFF');
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($this->em->getMetadataFactory()->getAllMetadata());
        $connection->executeStatement('PRAGMA foreign_keys = ON');
    }

    public function testRegisterTeacherAccountAndRedirectToTeacherPanel(): void
    {
        $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Załóż konto', [
            'registration_form[role]' => 'TEACHER',
            'registration_form[firstName]' => 'Anna',
            'registration_form[lastName]' => 'Nowak',
            'registration_form[email]' => 'Anna.Nowak@Szkola.pl',
            'registration_form[plainPassword][first]' => 'MocneHaslo#2026!',
            'registration_form[plainPassword][second]' => 'MocneHaslo#2026!',
            'registration_form[acceptTerms]' => true,
            'registration_form[acceptPrivacy]' => true,
            'registration_form[acceptCookies]' => true,
        ]);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Panel nauczyciela');

        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'anna.nowak@szkola.pl']);

        self::assertNotNull($user);
        self::assertSame(UserRole::Teacher, $user->getRole());
        self::assertSame('Anna', $user->getFirstName());
        self::assertSame('Nowak', $user->getLastName());
        self::assertNotSame('MocneHaslo#2026!', $user->getPassword());
        self::assertNotNull($user->getTermsAcceptedAt());
        self::assertNotNull($user->getPrivacyAcceptedAt());
        self::assertNotNull($user->getCookiesAcceptedAt());
        self::assertNotNull($user->getCreatedAt());
    }

    public function testRegisterStudentAccountAndRedirectToStudentPanel(): void
    {
        $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Załóż konto', [
            'registration_form[role]' => 'STUDENT',
            'registration_form[firstName]' => 'Maksymilian',
            'registration_form[lastName]' => 'Podgórski',
            'registration_form[email]' => 'maksymilian.p@szkola.pl',
            'registration_form[plainPassword][first]' => 'SuperBezpieczne#94!',
            'registration_form[plainPassword][second]' => 'SuperBezpieczne#94!',
            'registration_form[acceptTerms]' => true,
            'registration_form[acceptPrivacy]' => true,
            'registration_form[acceptCookies]' => true,
        ]);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Panel ucznia');

        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'maksymilian.p@szkola.pl']);

        self::assertNotNull($user);
        self::assertSame(UserRole::Student, $user->getRole());
    }

    public function testRegisterAcceptsTwelveCharMixedPassword(): void
    {
        $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Załóż konto', [
            'registration_form[role]' => 'STUDENT',
            'registration_form[firstName]' => 'Anna',
            'registration_form[lastName]' => 'Testowa',
            'registration_form[email]' => 'anna.testowa@szkola.pl',
            'registration_form[plainPassword][first]' => 'zaq1@WSXcde3',
            'registration_form[plainPassword][second]' => 'zaq1@WSXcde3',
            'registration_form[acceptTerms]' => true,
            'registration_form[acceptPrivacy]' => true,
            'registration_form[acceptCookies]' => true,
        ]);

        self::assertResponseRedirects('/');
        self::assertSame(1, $this->em->getRepository(User::class)->count());
    }

    public function testRegisterRejectsWeakPassword(): void
    {
        $this->client->request('GET', '/register');

        $this->client->submitForm('Załóż konto', [
            'registration_form[role]' => 'STUDENT',
            'registration_form[firstName]' => 'Jan',
            'registration_form[lastName]' => 'Kowalski',
            'registration_form[email]' => 'jan.k@szkola.pl',
            'registration_form[plainPassword][first]' => '12345678',
            'registration_form[plainPassword][second]' => '12345678',
            'registration_form[acceptTerms]' => true,
            'registration_form[acceptPrivacy]' => true,
            'registration_form[acceptCookies]' => true,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->em->getRepository(User::class)->count());
    }

    public function testRegisterRejectsLowercaseOnlyPassword(): void
    {
        $this->client->request('GET', '/register');

        $this->client->submitForm('Załóż konto', [
            'registration_form[role]' => 'STUDENT',
            'registration_form[firstName]' => 'Jan',
            'registration_form[lastName]' => 'Kowalski',
            'registration_form[email]' => 'jan.male@szkola.pl',
            'registration_form[plainPassword][first]' => 'tylkomalehaslo',
            'registration_form[plainPassword][second]' => 'tylkomalehaslo',
            'registration_form[acceptTerms]' => true,
            'registration_form[acceptPrivacy]' => true,
            'registration_form[acceptCookies]' => true,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->em->getRepository(User::class)->count());
    }

    public function testRegisterRejectsDuplicateEmailCaseInsensitively(): void
    {
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $existing = (new User())
            ->setEmail('jan@szkola.pl')
            ->setRole(UserRole::Student)
            ->setFirstName('Jan')
            ->setLastName('Kowalski')
            ->setCreatedAt(new \DateTimeImmutable());
        $existing->setPassword($hasher->hashPassword($existing, 'MocneHaslo#2026!'));
        $this->em->persist($existing);
        $this->em->flush();

        $this->client->request('GET', '/register');
        $this->client->submitForm('Załóż konto', [
            'registration_form[role]' => 'TEACHER',
            'registration_form[firstName]' => 'Janusz',
            'registration_form[lastName]' => 'Kowalski',
            'registration_form[email]' => 'JAN@szkola.pl',
            'registration_form[plainPassword][first]' => 'InneMocneHaslo#2026!',
            'registration_form[plainPassword][second]' => 'InneMocneHaslo#2026!',
            'registration_form[acceptTerms]' => true,
            'registration_form[acceptPrivacy]' => true,
            'registration_form[acceptCookies]' => true,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.field-group--invalid .field-errors', 'Konto z tym adresem e-mail już istnieje.');
        self::assertSame(1, $this->em->getRepository(User::class)->count());
    }

    #[DataProvider('provideConsents')]
    public function testRegisterRequiresEachConsent(string $missingConsent, string $expectedError): void
    {
        $this->client->request('GET', '/register');

        $this->client->submitForm('Załóż konto', [
            'registration_form[role]' => 'STUDENT',
            'registration_form[firstName]' => 'Zofia',
            'registration_form[lastName]' => 'Wiśniewska',
            'registration_form[email]' => 'zofia.w@szkola.pl',
            'registration_form[plainPassword][first]' => 'MocneHaslo#2026!',
            'registration_form[plainPassword][second]' => 'MocneHaslo#2026!',
            'registration_form[acceptTerms]' => 'acceptTerms' !== $missingConsent,
            'registration_form[acceptPrivacy]' => 'acceptPrivacy' !== $missingConsent,
            'registration_form[acceptCookies]' => 'acceptCookies' !== $missingConsent,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.consent-item .field-errors', $expectedError);
        self::assertSame(0, $this->em->getRepository(User::class)->count());
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideConsents(): iterable
    {
        yield 'terms' => ['acceptTerms', 'Zaakceptuj regulamin serwisu.'];
        yield 'privacy' => ['acceptPrivacy', 'Zaakceptuj politykę prywatności.'];
        yield 'cookies' => ['acceptCookies', 'Zaakceptuj politykę plików cookies.'];
    }

    public function testRegisterRejectsDifferentPasswords(): void
    {
        $this->client->request('GET', '/register');

        $this->client->submitForm('Załóż konto', [
            'registration_form[role]' => 'STUDENT',
            'registration_form[firstName]' => 'Zofia',
            'registration_form[lastName]' => 'Wiśniewska',
            'registration_form[email]' => 'zofia.w@szkola.pl',
            'registration_form[plainPassword][first]' => 'MocneHaslo#2026!',
            'registration_form[plainPassword][second]' => 'InneHaslo#2026!',
            'registration_form[acceptTerms]' => true,
            'registration_form[acceptPrivacy]' => true,
            'registration_form[acceptCookies]' => true,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.field-errors', 'Podane hasła muszą być identyczne.');
        self::assertSame(0, $this->em->getRepository(User::class)->count());
    }
}
