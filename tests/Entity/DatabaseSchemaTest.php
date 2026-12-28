<?php

namespace App\Tests\Entity;

use App\Entity\Chart;
use App\Entity\ChartColor;
use App\Entity\Observation;
use App\Entity\ResetPasswordRequest;
use App\Entity\Subject;
use App\Entity\User;
use App\Entity\UserRating;
use App\Enum\ChartType;
use App\Enum\Rating;
use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\ApplicationTester;

class DatabaseSchemaTest extends DatabaseTestCase
{
    protected function createSchema(): void
    {
        $this->assertCommandIsSuccessful(static::runCommand('doctrine:migrations:migrate', interactive: false));
    }

    public function testMigrationsMatchEntities(): void
    {
        // Doctrine ignores its migrations table only if the console events are dispatched, which runCommand() doesn't do.
        $application = new Application(self::$kernel);
        $application->setAutoExit(false);
        $tester = new ApplicationTester($application);

        self::assertSame(0, $tester->run(['command' => 'doctrine:schema:validate']), $tester->getDisplay());
    }

    /**
     * @param class-string<\BackedEnum> $enum
     */
    #[DataProvider('provideEnumColumns')]
    public function testDatabaseAcceptsOnlyEnumValues(string $table, string $column, string $enum): void
    {
        $this->createDataInEveryTable();
        $connection = $this->em->getConnection();
        foreach ($enum::cases() as $case) {
            $connection->executeStatement("UPDATE $table SET $column = ?", [$case->value]);
        }

        $this->expectException(DriverException::class);
        $this->expectExceptionMessage('CHECK constraint failed');
        $connection->executeStatement("UPDATE $table SET $column = 'WRONG'");
    }

    public static function provideEnumColumns(): iterable
    {
        yield 'user role' => ['user', 'role', UserRole::class];
        yield 'chart type' => ['chart', 'type', ChartType::class];
        yield 'rating' => ['user_rating', 'rating', Rating::class];
    }

    public function testConstraintsMigrationKeepsExistingData(): void
    {
        $this->createDataInEveryTable();
        $before = $this->allRows();

        foreach (['prev', 'latest'] as $version) {
            // Doctrine cannot execute the same migration object twice.
            self::ensureKernelShutdown();
            $this->assertCommandIsSuccessful(static::runCommand('doctrine:migrations:migrate', ['version' => $version], interactive: false));
            self::assertSame($before, $this->allRows());
        }

        $connection = static::getContainer()->get(EntityManagerInterface::class)->getConnection();
        self::assertSame([], $connection->fetchAllAssociative('PRAGMA foreign_key_check'));
        self::assertEquals(1, $connection->fetchOne('PRAGMA foreign_keys'));
    }

    public function testDeletingUserDeletesResetPasswordRequests(): void
    {
        $this->createDataInEveryTable();

        $this->em->getConnection()->executeStatement('DELETE FROM user');

        self::assertSame(0, $this->em->getRepository(ResetPasswordRequest::class)->count());
    }

    public function testDeletingCategoryDeletesItsData(): void
    {
        $this->createDataInEveryTable();

        $this->em->getConnection()->executeStatement('DELETE FROM category');

        foreach ([Observation::class, UserRating::class, Chart::class, ChartColor::class] as $entity) {
            self::assertSame(0, $this->em->getRepository($entity)->count(), $entity);
        }
        self::assertSame(2, $this->em->getRepository(User::class)->count());
    }

    public function testStudentIsAssignedToCategoryOnce(): void
    {
        $category = $this->createCategory($this->createUser('nauczyciel@szkola.pl', UserRole::Teacher));
        $student = $this->createUser('ala@szkola.pl', UserRole::Student);
        $this->createObservation($category, $student);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->createObservation($category, $student);
    }

    public function testStudentRatesCategoryOnce(): void
    {
        $category = $this->createCategory($this->createUser('nauczyciel@szkola.pl', UserRole::Teacher));
        $student = $this->createUser('ala@szkola.pl', UserRole::Student);
        $rating = (new UserRating())->setCategory($category)->setUser($student)->setRating(Rating::Happy)->setCreatedAt(new \DateTimeImmutable());
        $this->save($rating);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->save(clone $rating);
    }

    public function testChartHasOneColorPerPosition(): void
    {
        $chart = $this->createChart($this->createCategory($this->createUser('nauczyciel@szkola.pl', UserRole::Teacher)));
        $this->save((new ChartColor())->setChart($chart)->setPosition(0)->setColor('#127848'));

        $this->expectException(UniqueConstraintViolationException::class);
        $this->save((new ChartColor())->setChart($chart)->setPosition(0)->setColor('#0b5cab'));
    }

    public function testSubjectNameIsUniqueInAnyLetterCase(): void
    {
        $this->save((new Subject())->setName('Łacina'));

        $this->expectException(UniqueConstraintViolationException::class);
        $this->save((new Subject())->setName('łACINA'));
    }

    public function testUsedSubjectCannotBeDeleted(): void
    {
        $category = $this->createCategory($this->createUser('nauczyciel@szkola.pl', UserRole::Teacher));

        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->em->getConnection()->delete('subject', ['id' => $category->getSubject()->getId()]);
    }

    private function createDataInEveryTable(): void
    {
        $now = new \DateTimeImmutable();
        $category = $this->createCategory($this->createUser('nauczyciel@szkola.pl', UserRole::Teacher));
        $student = $this->createUser('ala@szkola.pl', UserRole::Student);
        $this->createObservation($category, $student, '10');
        $this->save((new UserRating())->setCategory($category)->setUser($student)->setRating(Rating::Happy)->setCreatedAt($now));
        $this->save((new ChartColor())->setChart($this->createChart($category))->setPosition(0)->setColor('#127848'));
        $this->save(new ResetPasswordRequest($student, $now, 'selector', 'token'));
    }

    private function allRows(): array
    {
        $rows = [];
        foreach ($this->em->getMetadataFactory()->getAllMetadata() as $metadata) {
            $rows[$metadata->getTableName()] = $this->em->getConnection()->fetchAllAssociative('SELECT * FROM '.$metadata->getTableName());
            self::assertNotEmpty($rows[$metadata->getTableName()]);
        }

        return $rows;
    }
}
