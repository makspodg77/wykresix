<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AccountPasswordChangeTest extends WebTestCase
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

    public function testLoggedInUserCanChangePasswordAndLoginWithNewPassword(): void
    {
        $user = $this->createUser('maksymilian.p@szkola.pl', UserRole::Student, 'StareHaslo#1!');
        $this->em->persist($user);
        $this->em->flush();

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
        $user = $this->createUser('wrong@szkola.pl', UserRole::Student, 'StareHaslo#1!');
        $this->em->persist($user);
        $this->em->flush();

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
        $user = $this->createUser('weak@szkola.pl', UserRole::Student, 'StareHaslo#1!');
        $this->em->persist($user);
        $this->em->flush();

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
        $user = $this->createUser('reuse@szkola.pl', UserRole::Student, 'StareHaslo#1!');
        $this->em->persist($user);
        $this->em->flush();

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
        $user = $this->createUser('different@szkola.pl', UserRole::Student, 'StareHaslo#1!');
        $this->em->persist($user);
        $this->em->flush();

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
