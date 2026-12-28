<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Observation;
use App\Entity\User;
use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;

class ObservationControllerTest extends DatabaseTestCase
{
    private Category $category;
    private User $ala;
    private User $jan;
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $teacher = $this->createUser('nauczyciel@szkola.pl', UserRole::Teacher);
        $this->category = $this->createCategory($teacher);
        $this->ala = $this->createUser('ala@szkola.pl', UserRole::Student, 'Ala');
        $this->jan = $this->createUser('jan@szkola.pl', UserRole::Student, 'Jan');
        $this->createObservation($this->category, $this->ala, '10');
        $this->createObservation($this->category, $this->jan);
        $this->path = '/categories/'.$this->category->getId().'/observations';
        $this->em->clear();
        $this->client->loginUser($teacher);
    }

    public function testTeacherSeesAllResults(): void
    {
        $this->client->request('GET', $this->path);

        self::assertResponseIsSuccessful();
        $dates = ['createdAt' => '2026-01-01T00:00:00+00:00', 'updatedAt' => '2026-01-01T00:00:00+00:00'];
        self::assertEquals(['observations' => [
            ['student' => ['id' => $this->ala->getId(), 'firstName' => 'Ala', 'lastName' => 'Użytkownik'], 'grade' => 10, 'percent' => 50] + $dates,
            ['student' => ['id' => $this->jan->getId(), 'firstName' => 'Jan', 'lastName' => 'Użytkownik'], 'grade' => null, 'percent' => null] + $dates,
        ]], $this->responseData());
    }

    public function testResultsFormSortsStudentsByPolishAlphabet(): void
    {
        $category = $this->em->find(Category::class, $this->category->getId());
        foreach (['Zielińska', 'Śliwa', 'Łukasik', 'Adamska'] as $i => $lastName) {
            $this->createObservation($category, $this->createUser("uczen$i@szkola.pl", UserRole::Student)->setLastName($lastName));
        }
        $this->em->clear();

        $crawler = $this->client->request('GET', '/categories/'.$this->category->getId().'/results');

        self::assertSame(
            ['Test Adamska', 'Test Łukasik', 'Test Śliwa', 'Ala Użytkownik', 'Jan Użytkownik', 'Test Zielińska'],
            $crawler->filter('.diagnosis-form label')->each(static fn ($label) => $label->text()),
        );
    }

    public function testTeacherSavesManyGrades(): void
    {
        $this->jsonRequestWithToken('PUT', $this->path, ['observations' => [$this->ala->getId() => 0, $this->jan->getId() => 20]]);

        self::assertResponseStatusCodeSame(204);
        self::assertEquals(0, $this->observation($this->ala)->getGrade());
        self::assertNotNull($this->observation($this->ala)->getGrade());
        self::assertEquals(20, $this->observation($this->jan)->getGrade());
        self::assertGreaterThan(new \DateTimeImmutable('2026-01-01'), $this->observation($this->ala)->getUpdatedAt());
    }

    public function testClearedGradeKeepsStudentAssigned(): void
    {
        $this->jsonRequestWithToken('PUT', $this->path, ['observations' => [$this->ala->getId() => null]]);

        self::assertResponseStatusCodeSame(204);
        self::assertNotNull($this->observation($this->ala));
        self::assertNull($this->observation($this->ala)->getGrade());
    }

    public function testErrorsAreReturnedPerStudentAndNothingIsSaved(): void
    {
        $unassigned = $this->createUser('obcy@szkola.pl', UserRole::Student);
        $other = $this->createUser('ola@szkola.pl', UserRole::Student);
        $this->createObservation($this->em->find(Category::class, $this->category->getId()), $other);
        $this->em->clear();

        $this->jsonRequestWithToken('PUT', $this->path, ['observations' => [
            $this->ala->getId() => 15,
            $this->jan->getId() => 20.01,
            $other->getId() => -1,
            $unassigned->getId() => 5,
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['errors' => [
            $this->jan->getId() => 'out_of_range',
            $other->getId() => 'out_of_range',
            $unassigned->getId() => 'not_assigned',
        ]], $this->responseData());
        self::assertEquals(10, $this->observation($this->ala)->getGrade());
    }

    public function testSavingRequiresCsrfToken(): void
    {
        $this->client->jsonRequest('PUT', $this->path, ['observations' => [$this->ala->getId() => 15]]);

        self::assertResponseStatusCodeSame(403);
        self::assertEquals(10, $this->observation($this->ala)->getGrade());
    }

    private function observation(User $student): ?Observation
    {
        $this->em->clear();

        return $this->em->getRepository(Observation::class)->findOneBy(['user' => $student->getId()]);
    }
}
