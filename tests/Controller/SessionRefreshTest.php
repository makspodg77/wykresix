<?php

namespace App\Tests\Controller;

use App\Enum\UserRole;
use App\Tests\DatabaseTestCase;

class SessionRefreshTest extends DatabaseTestCase
{
    public function testAuthenticatedUserCanRefreshTheSessionWithCsrfProtection(): void
    {
        $user = $this->createUser('nauczyciel@szkola.pl', UserRole::Teacher);
        $this->client->loginUser($user);

        $this->client->request('POST', '/session/refresh', server: [
            'HTTP_X_CSRF_TOKEN' => 'csrf-token',
            'HTTP_ORIGIN' => 'http://localhost',
        ]);

        self::assertResponseStatusCodeSame(204);
    }

    public function testSessionRefreshRequiresCsrfToken(): void
    {
        $this->client->loginUser($this->createUser('nauczyciel@szkola.pl', UserRole::Teacher));

        $this->client->request('POST', '/session/refresh');

        self::assertResponseStatusCodeSame(403);
    }
}
