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
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AuthSecurityAut3Test extends WebTestCase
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

    #[DataProvider('provideRejectedRegistrationPasswords')]
    public function testRegistrationRejectsWeakPasswordVariants(string $password, string $expectedError): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Załóż konto', [
            'registration_form[role]' => 'STUDENT',
            'registration_form[firstName]' => 'Maksymilian',
            'registration_form[lastName]' => 'Testowy',
            'registration_form[email]' => 'maksymilian.p@szkola.pl',
            'registration_form[plainPassword][first]' => $password,
            'registration_form[plainPassword][second]' => $password,
            'registration_form[acceptTerms]' => true,
            'registration_form[acceptPrivacy]' => true,
            'registration_form[acceptCookies]' => true,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.field-group--invalid .field-errors', $expectedError);
        self::assertSame(0, $this->em->getRepository(User::class)->count());
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideRejectedRegistrationPasswords(): iterable
    {
        yield 'common dictionary password' => ['Haslo123!', 'mniej popularne hasło'];
        yield 'repeated character password' => ['Aaaaaaa1!', 'powtarzania tych samych znaków'];
        yield 'contains email login' => ['Maksymilian.p#2026', 'loginu e-mail'];
    }

    public function testEmailUniquenessEnforcedAcrossWhitespaceAndCase(): void
    {
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $existing = (new User())
            ->setEmail('maksymilian.p@szkola.pl')
            ->setRole(UserRole::Student)
            ->setFirstName('Maksymilian')
            ->setLastName('Pierwszy')
            ->setCreatedAt(new \DateTimeImmutable());
        $existing->setPassword($hasher->hashPassword($existing, 'zaq1@WSXcde3'));
        $this->em->persist($existing);
        $this->em->flush();

        $this->client->request('GET', '/register');
        $this->client->submitForm('Załóż konto', [
            'registration_form[role]' => 'TEACHER',
            'registration_form[firstName]' => 'Maksymilian',
            'registration_form[lastName]' => 'Drugi',
            'registration_form[email]' => '  Maksymilian.P@Szkola.PL  ',
            'registration_form[plainPassword][first]' => 'InneBezpieczne#99!',
            'registration_form[plainPassword][second]' => 'InneBezpieczne#99!',
            'registration_form[acceptTerms]' => true,
            'registration_form[acceptPrivacy]' => true,
            'registration_form[acceptCookies]' => true,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.field-group--invalid .field-errors', 'Konto z tym adresem e-mail już istnieje.');
        self::assertSame(1, $this->em->getRepository(User::class)->count());

        /** @var ValidatorInterface $validator */
        $validator = static::getContainer()->get(ValidatorInterface::class);
        $duplicateEntity = (new User())
            ->setEmail('MAKSYMILIAN.P@SZKOLA.PL')
            ->setRole(UserRole::Student)
            ->setFirstName('Duplikat')
            ->setLastName('Test')
            ->setCreatedAt(new \DateTimeImmutable());
        $violations = $validator->validate($duplicateEntity);

        self::assertGreaterThan(0, \count($violations));
        self::assertSame('email', $violations[0]->getPropertyPath());
        self::assertSame('Konto z tym adresem e-mail już istnieje.', $violations[0]->getMessage());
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
}
