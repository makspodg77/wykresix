<?php

namespace App\Tests\Controller;

use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;

class HomeControllerTest extends DatabaseTestCase
{
    public function testTeacherTableHasOneHeaderPerColumn(): void
    {
        $teacher = $this->createUser('nauczyciel@szkola.pl', UserRole::Teacher);
        $this->createCategory($teacher);
        $this->client->loginUser($teacher);

        $crawler = $this->client->request('GET', '/');

        self::assertCount(1, $crawler->filter('.category-table thead tr'));
        self::assertSame(
            $crawler->filter('.category-table tbody tr td')->extract(['data-label']),
            $crawler->filter('.category-table thead th')->each(static fn ($header) => $header->text()),
        );
    }
}
