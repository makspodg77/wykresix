<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Chart;
use App\Entity\ChartColor;
use App\Entity\User;
use App\Enum\ChartType;
use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ChartControllerTest extends DatabaseTestCase
{
    private User $teacher;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = $this->createUser('nauczyciel@szkola.pl', UserRole::Teacher);
        $this->category = $this->createCategory($this->teacher);
        $this->client->loginUser($this->teacher);
    }

    public function testTeacherCreatesChart(): void
    {
        $this->em->clear();
        $this->jsonRequestWithToken('POST', '/charts', $this->input($this->category));

        self::assertResponseStatusCodeSame(201);
        $chart = $this->em->find(Chart::class, $this->responseData()['id']);
        self::assertSame($this->category->getId(), $chart->getCategory()->getId());
        self::assertSame('Wyniki klasy', $chart->getName());
        self::assertSame(ChartType::Bar, $chart->getType());
        self::assertSame('Tytuł', $chart->getTitle());
        self::assertSame('Uczeń', $chart->getXAxisLabel());
        self::assertSame('Wynik', $chart->getYAxisLabel());
        self::assertTrue($chart->isShowLegend());
    }

    public function testChartDataSkipsStudentsWithoutGrade(): void
    {
        $chart = $this->createChart($this->category);
        $this->createObservation($this->category, $this->createUser('ala@szkola.pl', UserRole::Student, 'Ala'), '10');
        $this->createObservation($this->category, $this->createUser('jan@szkola.pl', UserRole::Student, 'Jan'));
        $this->createObservation($this->category, $this->createUser('zenon@szkola.pl', UserRole::Student, 'Zenon'), '0');
        $this->em->clear();

        $this->client->request('GET', '/charts/'.$chart->getId());

        self::assertResponseIsSuccessful();
        self::assertEquals([
            'id' => $chart->getId(),
            'name' => 'Rozkład',
            'type' => 'HISTOGRAM',
            'title' => null,
            'xAxisLabel' => null,
            'yAxisLabel' => null,
            'showLegend' => false,
            'labels' => ['Ala Użytkownik', 'Zenon Użytkownik'],
            'values' => [50, 0],
        ], $this->responseData());
    }

    public function testTeacherEditsChart(): void
    {
        $chart = $this->createChart($this->category);
        $this->em->clear();

        $this->jsonRequestWithToken('PUT', '/charts/'.$chart->getId(), $this->input($this->category));

        self::assertResponseStatusCodeSame(204);
        $this->em->clear();
        $chart = $this->em->find(Chart::class, $chart->getId());
        self::assertSame('Wyniki klasy', $chart->getName());
        self::assertSame(ChartType::Bar, $chart->getType());
    }

    public function testTeacherDeletesChartWithItsColors(): void
    {
        $chart = $this->createChart($this->category);
        $this->save((new ChartColor())->setChart($chart)->setPosition(0)->setColor('#127848'));
        $this->em->clear();

        $this->jsonRequestWithToken('DELETE', '/charts/'.$chart->getId());

        self::assertResponseStatusCodeSame(204);
        self::assertSame(0, $this->em->getRepository(Chart::class)->count());
        self::assertSame(0, $this->em->getRepository(ChartColor::class)->count());
    }

    public function testTeacherCannotUseCategoryOfAnotherTeacher(): void
    {
        $foreign = $this->createCategory($this->createUser('inny@szkola.pl', UserRole::Teacher), subject: 'Przyroda');
        $chart = $this->createChart($this->category);
        $this->em->clear();

        $this->jsonRequestWithToken('POST', '/charts', $this->input($foreign));
        self::assertResponseStatusCodeSame(404);

        $this->jsonRequestWithToken('PUT', '/charts/'.$chart->getId(), $this->input($foreign));
        self::assertResponseStatusCodeSame(404);

        $this->em->clear();
        self::assertSame(1, $this->em->getRepository(Chart::class)->count());
        self::assertSame($this->category->getId(), $this->em->find(Chart::class, $chart->getId())->getCategory()->getId());
    }

    #[DataProvider('provideWriteRequests')]
    public function testWriteRequestRequiresCsrfToken(string $method, bool $existing): void
    {
        $chart = $this->createChart($this->category);
        $this->em->clear();

        $this->client->jsonRequest($method, $existing ? '/charts/'.$chart->getId() : '/charts', $this->input($this->category));

        self::assertResponseStatusCodeSame(403);
        self::assertSame(1, $this->em->getRepository(Chart::class)->count(['name' => 'Rozkład']));
        self::assertSame(1, $this->em->getRepository(Chart::class)->count());
    }

    public static function provideWriteRequests(): iterable
    {
        yield 'create' => ['POST', false];
        yield 'edit' => ['PUT', true];
        yield 'delete' => ['DELETE', true];
    }

    private function input(Category $category): array
    {
        return [
            'categoryId' => $category->getId(),
            'name' => 'Wyniki klasy',
            'type' => 'BAR',
            'showLegend' => true,
            'title' => 'Tytuł',
            'xAxisLabel' => 'Uczeń',
            'yAxisLabel' => 'Wynik',
        ];
    }
}
