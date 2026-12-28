<?php

namespace App\Tests\DataFixtures;

use App\Entity\Category;
use App\Entity\Observation;
use App\Entity\Subject;
use App\Entity\User;
use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class AppFixturesTest extends DatabaseTestCase
{
    /**
     * Runs the Doctrine commands of the README, so that the README and the application stay in sync.
     */
    protected function createSchema(): void
    {
        $readme = file_get_contents(static::getContainer()->getParameter('kernel.project_dir').'/README.md');
        preg_match_all('/^\s*php bin\/console (doctrine:\S+)/m', $readme, $matches);
        self::assertSame(['doctrine:migrations:migrate', 'doctrine:fixtures:load'], $matches[1]);

        foreach ($matches[1] as $command) {
            $this->assertCommandIsSuccessful(static::runCommand($command, interactive: false));
        }
    }

    public function testFixturesContainRequiredData(): void
    {
        $users = $this->em->getRepository(User::class);
        self::assertSame(1, $users->count(['role' => UserRole::Teacher]));
        self::assertSame(5, $users->count(['role' => UserRole::Student]));
        self::assertGreaterThanOrEqual(3, $this->em->getRepository(Subject::class)->count());
        self::assertSame(1, $this->em->getRepository(Observation::class)->count(['grade' => null]));

        $categories = $this->em->getRepository(Category::class)->findAll();
        self::assertCount(2, $categories);
        foreach ($categories as $category) {
            self::assertNotEmpty($category->getUserRatings());
            self::assertNotEmpty($category->getObservations()->filter(static fn (Observation $observation) => null !== $observation->getGrade()));
            foreach ($category->getObservations() as $observation) {
                self::assertSame(UserRole::Student, $observation->getUser()->getRole());
                self::assertLessThanOrEqual((float) $category->getMaxScore(), (float) $observation->getGrade());
            }
        }
    }

    #[DataProvider('provideAccounts')]
    public function testReadmeAccountCanLogIn(string $email, string $expectedHeading): void
    {
        $readme = file_get_contents(static::getContainer()->getParameter('kernel.project_dir').'/README.md');
        self::assertStringContainsString($email, $readme);
        self::assertSame(1, preg_match('/hasło: `([^`]+)`/u', $readme, $matches));

        $this->client->request('GET', '/login');
        $this->client->submitForm('Zaloguj', ['_username' => $email, '_password' => $matches[1]]);
        $this->client->followRedirect();

        self::assertSelectorTextContains('h1', $expectedHeading);
        self::assertSelectorExists('.diagnosis-table tbody tr');
    }

    public static function provideAccounts(): iterable
    {
        yield 'teacher' => ['nauczyciel@example.com', 'Panel nauczyciela'];
        yield 'student' => ['uczen1@example.com', 'Panel ucznia'];
    }
}
