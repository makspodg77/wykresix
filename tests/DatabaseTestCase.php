<?php

namespace App\Tests;

use App\Entity\Category;
use App\Entity\Chart;
use App\Entity\Observation;
use App\Entity\Subject;
use App\Entity\User;
use App\Enum\ChartType;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class DatabaseTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $connection = $this->em->getConnection();
        $connection->executeStatement('PRAGMA foreign_keys = OFF');
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($this->em))->dropDatabase();
        $this->createSchema();
        $connection->executeStatement('PRAGMA foreign_keys = ON');
    }

    protected function createSchema(): void
    {
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());
    }

    protected function createUser(string $email, UserRole $role, string $firstName = 'Test'): User
    {
        return $this->save((new User())
            ->setEmail($email)
            ->setRole($role)
            ->setPassword('unused')
            ->setFirstName($firstName)
            ->setLastName('Użytkownik')
            ->setCreatedAt(new \DateTimeImmutable()));
    }

    protected function createUserWithPassword(string $email, UserRole $role, string $plainPassword): User
    {
        $user = $this->createUser($email, $role);
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, $plainPassword));

        return $this->save($user);
    }

    protected function createCategory(User $teacher, string $name = 'Ułamki', string $subject = 'Matematyka'): Category
    {
        $now = new \DateTimeImmutable();

        return $this->save((new Category())
            ->setName($name)
            ->setTestDate($now)
            ->setMaxScore('20')
            ->setCreatedAt($now)
            ->setUpdatedAt($now)
            ->setUser($teacher)
            ->setSubject($this->save((new Subject())->setName($subject))));
    }

    protected function createObservation(Category $category, User $student, ?string $grade = null): Observation
    {
        $assignedAt = new \DateTimeImmutable('2026-01-01');

        return $this->save((new Observation())
            ->setCategory($category)
            ->setUser($student)
            ->setGrade($grade)
            ->setCreatedAt($assignedAt)
            ->setUpdatedAt($assignedAt));
    }

    protected function createChart(Category $category): Chart
    {
        $now = new \DateTimeImmutable();

        return $this->save((new Chart())
            ->setName('Rozkład')
            ->setType(ChartType::Histogram)
            ->setShowLegend(false)
            ->setCreatedAt($now)
            ->setUpdatedAt($now)
            ->setCategory($category));
    }

    /**
     * @template T of object
     *
     * @param T $entity
     *
     * @return T
     */
    protected function save(object $entity): object
    {
        $this->em->persist($entity);
        $this->em->flush();

        return $entity;
    }

    protected function jsonRequestWithToken(string $method, string $path, array $data = []): void
    {
        $this->client->jsonRequest($method, $path, $data, [
            'HTTP_X_CSRF_TOKEN' => 'csrf-token',
            'HTTP_ORIGIN' => 'http://localhost',
        ]);
    }

    protected function responseData(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
