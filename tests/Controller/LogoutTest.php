<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class LogoutTest extends WebTestCase
{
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

    public function testStudentNavigatesToAccountScreenAndLogsOut(): void
    {
        $student = $this->createUser('maksymilian.p@szkola.pl', UserRole::Student, 'UczenHaslo#2026!');
        $this->em->persist($student);
        $this->em->flush();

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
        $teacher = $this->createUser('nauczyciel@szkola.pl', UserRole::Teacher, 'NauczycielHaslo#2026!');
        $this->em->persist($teacher);
        $this->em->flush();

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
        $student = $this->createUser('csrf@szkola.pl', UserRole::Student, 'UczenHaslo#2026!');
        $this->em->persist($student);
        $this->em->flush();

        $this->client->loginUser($student);
        $this->client->request('POST', '/logout', ['_csrf_token' => 'invalid']);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/account');
        self::assertResponseIsSuccessful();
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
