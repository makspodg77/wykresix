<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\UserRating;
use App\Enum\Rating;
use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;

class UserRatingControllerTest extends DatabaseTestCase
{
    private User $teacher;
    private User $student;
    private string $categoryPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = $this->createUser('nauczyciel@szkola.pl', UserRole::Teacher);
        $this->student = $this->createUser('ala@szkola.pl', UserRole::Student, 'Ala');
        $category = $this->createCategory($this->teacher);
        $this->createObservation($category, $this->student);
        $this->categoryPath = '/categories/'.$category->getId();
        $this->em->clear();
    }

    public function testStudentSavesAndChangesRating(): void
    {
        $this->client->loginUser($this->student);
        $crawler = $this->client->request('GET', $this->categoryPath.'/rating');
        self::assertSame(['Smutna', 'Neutralna', 'Zadowolona'], $crawler->filter('.rating-btn')->each(static fn ($button) => $button->text()));
        self::assertSame(['Smutna buźka', 'Neutralna buźka', 'Zadowolona buźka'], $crawler->filter('.rating-btn')->extract(['aria-label']));
        self::assertSelectorNotExists('.rating-btn[aria-pressed="true"]');

        $this->rate('HAPPY');
        self::assertSelectorTextSame('.rating-btn[aria-pressed="true"]', 'Zadowolona');

        $this->rate('SAD');
        self::assertSelectorTextSame('.rating-btn[aria-pressed="true"]', 'Smutna');

        $ratings = $this->em->getRepository(UserRating::class)->findAll();
        self::assertCount(1, $ratings);
        self::assertSame(Rating::Sad, $ratings[0]->getRating());
        self::assertSame($this->student->getId(), $ratings[0]->getUser()->getId());
    }

    public function testTeacherSeesRatingCountsButCannotRate(): void
    {
        $this->client->loginUser($this->student);
        $this->client->request('GET', $this->categoryPath.'/rating');
        $this->rate('HAPPY');

        $this->client->loginUser($this->teacher);
        $this->client->request('GET', $this->categoryPath);
        self::assertSelectorTextContains('main', 'Opinie uczniów: smutne 0, neutralne 0, zadowolone 1');

        $this->client->request('GET', $this->categoryPath.'/rating');
        self::assertResponseStatusCodeSame(404);
    }

    private function rate(string $rating): void
    {
        $this->client->submit($this->client->getCrawler()->filter('.rating-btn[value="'.$rating.'"]')->form());
        self::assertResponseRedirects($this->categoryPath.'/rating');
        $this->client->followRedirect();
    }
}
