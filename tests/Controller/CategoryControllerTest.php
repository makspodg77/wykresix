<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Subject;
use App\Entity\User;
use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class CategoryControllerTest extends DatabaseTestCase
{
    private const VALID = ['name' => 'Procenty', 'subject' => 'Matematyka', 'testDate' => '2026-12-01', 'maxScore' => 20];

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = $this->createUser('nauczyciel@szkola.pl', UserRole::Teacher);
        $this->client->loginUser($this->teacher);
    }

    #[DataProvider('provideInvalidInput')]
    public function testErrorsAreReturnedAsCodes(array $input, array $expectedErrors): void
    {
        $this->jsonRequestWithToken('POST', '/categories', $input + self::VALID);

        self::assertResponseStatusCodeSame(422);
        self::assertSame($expectedErrors, $this->errors());
        self::assertSame(0, $this->em->getRepository(Category::class)->count());
    }

    public static function provideInvalidInput(): iterable
    {
        yield 'blank' => [
            ['name' => ' ', 'subject' => ' ', 'testDate' => '', 'maxScore' => null],
            ['name' => 'blank', 'subject' => 'blank', 'testDate' => 'blank', 'maxScore' => 'blank'],
        ];
        yield 'too long' => [
            ['name' => str_repeat('a', 101), 'subject' => str_repeat('a', 101)],
            ['name' => 'too_long', 'subject' => 'too_long'],
        ];
        yield 'invalid date' => [['testDate' => '01.12.2026'], ['testDate' => 'invalid_date']];
        yield 'score out of range' => [['maxScore' => 0], ['maxScore' => 'out_of_range']];
    }

    public function testCategoriesShareSubjectInAnyLetterCase(): void
    {
        foreach (['język POLSKI', 'JĘZYK polski'] as $subject) {
            $this->jsonRequestWithToken('POST', '/categories', ['subject' => $subject] + self::VALID);
            self::assertResponseStatusCodeSame(201);
        }

        $subjects = $this->em->getRepository(Subject::class)->findAll();
        self::assertCount(1, $subjects);
        self::assertSame('Język polski', $subjects[0]->getName());
    }

    public function testMaxScoreCannotBeLowerThanSavedGrade(): void
    {
        $category = $this->createCategory($this->teacher);
        $this->createObservation($category, $this->createUser('ala@szkola.pl', UserRole::Student), '15');
        $this->em->clear();

        $this->jsonRequestWithToken('PUT', '/categories/'.$category->getId(), ['maxScore' => 10] + self::VALID);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['maxScore' => 'lower_than_grade'], $this->errors());
        $this->em->clear();
        self::assertEquals(20, $this->em->find(Category::class, $category->getId())->getMaxScore());
    }

    public function testDeletingRequiresConfirmation(): void
    {
        $category = $this->createCategory($this->teacher);
        $this->em->clear();

        $this->jsonRequestWithToken('DELETE', '/categories/'.$category->getId(), ['confirm' => false]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['confirm' => 'not_confirmed'], $this->errors());
        self::assertSame(1, $this->em->getRepository(Category::class)->count());
    }

    private function errors(): array
    {
        return array_column($this->responseData()['violations'], 'title', 'propertyPath');
    }
}
