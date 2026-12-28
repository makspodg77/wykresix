<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Chart;
use App\Entity\User;
use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class CategoryAccessTest extends DatabaseTestCase
{
    private Category $category;
    private Chart $chart;
    private User $assignedStudent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = $this->createCategory($this->createUser('nauczyciel.b@szkola.pl', UserRole::Teacher));
        $this->chart = $this->createChart($this->category);
        $this->assignedStudent = $this->createUser('ala@szkola.pl', UserRole::Student, 'Ala');
        $this->createObservation($this->category, $this->assignedStudent, '10');
        $this->createObservation($this->category, $this->createUser('zenon@szkola.pl', UserRole::Student, 'Zenon'), '15');
        $this->em->clear();
    }

    public function testStudentDoesNotSeeResultsOfAnotherStudent(): void
    {
        $this->client->loginUser($this->assignedStudent);
        $this->client->request('GET', $this->path('/categories/{category}/observations'));

        self::assertResponseIsSuccessful();
        $data = $this->responseData();
        self::assertSame(['own', 'group'], array_keys($data));
        self::assertEquals(10, $data['own']['grade']);
        self::assertEquals([50, 75], $data['group']);
        self::assertStringNotContainsString('Zenon', $this->client->getResponse()->getContent());
    }

    public function testTeacherDoesNotSeeCategoryOfAnotherTeacherOnHomePage(): void
    {
        $this->client->loginUser($this->createUser('nauczyciel.a@szkola.pl', UserRole::Teacher));
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextNotContains('body', 'Ułamki');
    }

    #[DataProvider('foreignRequests')]
    public function testAnotherTeacherGetsNotFound(string $method, string $path): void
    {
        $this->client->loginUser($this->createUser('nauczyciel.a@szkola.pl', UserRole::Teacher));
        $this->client->request($method, $this->path($path));

        self::assertResponseStatusCodeSame(404);
    }

    #[DataProvider('foreignRequests')]
    public function testUnassignedStudentGetsNotFound(string $method, string $path): void
    {
        $this->client->loginUser($this->createUser('obcy@szkola.pl', UserRole::Student));
        $this->client->request($method, $this->path($path));

        self::assertResponseStatusCodeSame(404);
    }

    public static function foreignRequests(): iterable
    {
        yield 'category page' => ['GET', '/categories/{category}'];
        yield 'category form' => ['GET', '/categories/{category}/edit'];
        yield 'category edit' => ['PUT', '/categories/{category}'];
        yield 'category delete' => ['DELETE', '/categories/{category}'];
        yield 'results form' => ['GET', '/categories/{category}/results'];
        yield 'observations' => ['GET', '/categories/{category}/observations'];
        yield 'observations edit' => ['PUT', '/categories/{category}/observations'];
        yield 'rating form' => ['GET', '/categories/{category}/rating'];
        yield 'rating save' => ['POST', '/categories/{category}/rating'];
        yield 'chart' => ['GET', '/charts/{chart}'];
        yield 'chart edit' => ['PUT', '/charts/{chart}'];
        yield 'chart delete' => ['DELETE', '/charts/{chart}'];
    }

    private function path(string $path): string
    {
        return strtr($path, ['{category}' => $this->category->getId(), '{chart}' => $this->chart->getId()]);
    }
}
