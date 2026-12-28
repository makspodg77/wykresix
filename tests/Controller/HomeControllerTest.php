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

        self::assertCount(1, $crawler->filter('.diagnosis-table thead tr'));
        self::assertSame(
            $crawler->filter('.diagnosis-table tbody tr td')->extract(['data-label']),
            $crawler->filter('.diagnosis-table thead th')->each(static fn ($header) => $header->text()),
        );
    }
}
