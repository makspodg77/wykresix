<?php

namespace App\Tests\Validator;

use App\Validator\StrongPassword;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class StrongPasswordValidatorTest extends KernelTestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
        $this->validator = static::getContainer()->get(ValidatorInterface::class);
    }

    #[DataProvider('provideValidPasswords')]
    public function testAcceptsStrongPasswords(string $password, ?string $email = null): void
    {
        $violations = $this->validator->validate($password, new StrongPassword(userEmail: $email));

        self::assertCount(0, $violations, sprintf('Expected "%s" to be valid.', $password));
    }

    /**
     * @return iterable<string, array{0: string, 1?: string|null}>
     */
    public static function provideValidPasswords(): iterable
    {
        yield '12-char mixed' => ['zaq1@WSXcde3', 'anna.testowa@szkola.pl'];
        yield 'sentence style' => ['MocneHaslo#2026!', 'anna.nowak@szkola.pl'];
        yield '8-char minimum valid' => ['Zaq1@wsx', 'jan@szkola.pl'];
    }

    #[DataProvider('provideWeakPasswords')]
    public function testRejectsWeakPasswords(string $password, string $expectedMessageFragment, ?string $email = null): void
    {
        $violations = $this->validator->validate($password, new StrongPassword(userEmail: $email));

        self::assertCount(1, $violations, sprintf('Expected "%s" to be rejected.', $password));
        self::assertStringContainsString($expectedMessageFragment, (string) $violations[0]->getMessage());
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2?: string|null}>
     */
    public static function provideWeakPasswords(): iterable
    {
        yield 'empty' => ['', 'Podaj hasło.'];
        yield 'too short' => ['Ab1!', 'co najmniej 8 znaków'];
        yield 'missing uppercase' => ['zaq1@wsxcde3', 'małej i wielkiej litery'];
        yield 'missing lowercase' => ['ZAQ1@WSXCDE3', 'małej i wielkiej litery'];
        yield 'letters only' => ['TylkoLiteryBezCyfr', 'cyfry lub znaku specjalnego'];
        yield 'digits only' => ['123456789', 'małej i wielkiej litery'];
        yield 'repeated sequence' => ['AAAAaaaa1!', 'powtarzania tych samych znaków'];
        yield 'too few unique chars' => ['Aa1Aa1Aa1', 'powtarzania tych samych znaków'];
        yield 'common haslo' => ['Haslo123!', 'mniej popularne hasło'];
        yield 'common password' => ['Password1!', 'mniej popularne hasło'];
        yield 'common qwerty' => ['Qwerty123!', 'mniej popularne hasło'];
        yield 'common wykresix' => ['Wykresix2026!', 'mniej popularne hasło'];
        yield 'common admin' => ['Admin123!', 'mniej popularne hasło'];
        yield 'contains email local part' => ['Maksymilian.p#2026', 'loginu e-mail', 'maksymilian.p@szkola.pl'];
    }
}
