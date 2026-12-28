<?php

namespace App\Tests\Controller;

use App\Entity\Category;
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
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AccountDeletionTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private UserPasswordHasherInterface $hasher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $connection = $this->em->getConnection();
        $connection->executeStatement('PRAGMA foreign_keys = OFF');
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($this->em->getMetadataFactory()->getAllMetadata());
        $connection->executeStatement('PRAGMA foreign_keys = ON');
    }

    public function testTeacherDeletesAccountAndAllOwnedData(): void
    {
        $now = new \DateTimeImmutable();

        $subject = (new Subject())->setName('Matematyka');
        $teacher = $this->createUser('nauczyciel@szkola.pl', UserRole::Teacher, 'TajneHaslo#2026!');
        $student = $this->createUser('uczen@szkola.pl', UserRole::Student, 'UczenHaslo#2026!');

        $category = (new Category())
            ->setName('Sprawdzian ułamki')
            ->setTestDate($now)
            ->setMaxScore('100.00')
            ->setCreatedAt($now)
            ->setUpdatedAt($now)
            ->setUser($teacher)
            ->setSubject($subject);

        $chart = (new Chart())
            ->setName('Rozkład wyników')
            ->setType(ChartType::Histogram)
            ->setShowLegend(false)
            ->setShareToken('publiczny-token-123')
            ->setCreatedAt($now)
            ->setUpdatedAt($now)
            ->setCategory($category);

        $chartColor = (new ChartColor())
            ->setPosition(0)
            ->setColor('#127848')
            ->setChart($chart);

        $observation = (new Observation())
            ->setCategory($category)
            ->setUser($student)
            ->setGrade('94.00')
            ->setCreatedAt($now)
            ->setUpdatedAt($now);

        $rating = (new UserRating())
            ->setCategory($category)
            ->setUser($student)
            ->setRating(Rating::Happy)
            ->setCreatedAt($now);

        $resetRequest = new ResetPasswordRequest(
            $teacher,
            $now->modify('+1 hour'),
            'selector123456789012',
            'hashed_token_value'
        );

        foreach ([$subject, $teacher, $student, $category, $chart, $chartColor, $observation, $rating, $resetRequest] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();

        $teacherId = $teacher->getId();
        $studentId = $student->getId();
        $subjectId = $subject->getId();

        $this->client->loginUser($teacher);
        $this->client->request('GET', '/account');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Usuń konto wraz z danymi', [
            'delete_account_form[currentPassword]' => 'TajneHaslo#2026!',
            'delete_account_form[confirmDeletion]' => true,
        ]);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-success', 'Konto oraz wszystkie powiązane dane zostały trwale usunięte.');

        $this->client->request('GET', '/');
        self::assertResponseRedirects('/login');

        $this->em->clear();
        self::assertNull($this->em->find(User::class, $teacherId));
        self::assertSame(0, $this->em->getRepository(Category::class)->count());
        self::assertSame(0, $this->em->getRepository(Chart::class)->count());
        self::assertSame(0, $this->em->getRepository(ChartColor::class)->count());
        self::assertSame(0, $this->em->getRepository(Observation::class)->count());
        self::assertSame(0, $this->em->getRepository(UserRating::class)->count());
        self::assertSame(0, $this->em->getRepository(ResetPasswordRequest::class)->count());
        self::assertNotNull($this->em->find(Subject::class, $subjectId));
        self::assertNotNull($this->em->find(User::class, $studentId));
    }

    public function testStudentDeletesAccountAndOnlyOwnData(): void
    {
        $now = new \DateTimeImmutable();

        $subject = (new Subject())->setName('Przyroda');
        $teacher = $this->createUser('nauczyciel2@szkola.pl', UserRole::Teacher, 'TajneHaslo#2026!');
        $student1 = $this->createUser('dziecko1@szkola.pl', UserRole::Student, 'DzieckoHaslo#1!');
        $student2 = $this->createUser('dziecko2@szkola.pl', UserRole::Student, 'DzieckoHaslo#2!');

        $category = (new Category())
            ->setName('Diagnoza wiosenna')
            ->setTestDate($now)
            ->setMaxScore('50.00')
            ->setCreatedAt($now)
            ->setUpdatedAt($now)
            ->setUser($teacher)
            ->setSubject($subject);

        $obs1 = (new Observation())
            ->setCategory($category)
            ->setUser($student1)
            ->setGrade('45.00')
            ->setCreatedAt($now)
            ->setUpdatedAt($now);

        $obs2 = (new Observation())
            ->setCategory($category)
            ->setUser($student2)
            ->setGrade('40.00')
            ->setCreatedAt($now)
            ->setUpdatedAt($now);

        $rating1 = (new UserRating())
            ->setCategory($category)
            ->setUser($student1)
            ->setRating(Rating::Happy)
            ->setCreatedAt($now);

        $rating2 = (new UserRating())
            ->setCategory($category)
            ->setUser($student2)
            ->setRating(Rating::Neutral)
            ->setCreatedAt($now);

        $reset1 = new ResetPasswordRequest(
            $student1,
            $now->modify('+1 hour'),
            'selector_student_123',
            'hashed_token_student'
        );

        foreach ([$subject, $teacher, $student1, $student2, $category, $obs1, $obs2, $rating1, $rating2, $reset1] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();

        $student1Id = $student1->getId();
        $student2Id = $student2->getId();

        $this->client->loginUser($student1);
        $this->client->request('GET', '/account');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Usuń konto wraz z danymi', [
            'delete_account_form[currentPassword]' => 'DzieckoHaslo#1!',
            'delete_account_form[confirmDeletion]' => true,
        ]);

        self::assertResponseRedirects('/login');

        $this->em->clear();
        self::assertNull($this->em->find(User::class, $student1Id));
        self::assertNotNull($this->em->find(User::class, $student2Id));
        self::assertSame(1, $this->em->getRepository(Category::class)->count());
        self::assertSame(1, $this->em->getRepository(Observation::class)->count());
        self::assertSame(1, $this->em->getRepository(UserRating::class)->count());
        self::assertSame(0, $this->em->getRepository(ResetPasswordRequest::class)->count());
    }

    public function testDeleteAccountRejectsIncorrectPassword(): void
    {
        $student = $this->createUser('uczen3@szkola.pl', UserRole::Student, 'PrawidloweHaslo#1!');
        $this->em->persist($student);
        $this->em->flush();
        $studentId = $student->getId();

        $this->client->loginUser($student);
        $this->client->request('GET', '/account');

        $this->client->submitForm('Usuń konto wraz z danymi', [
            'delete_account_form[currentPassword]' => 'BledneHaslo#999!',
            'delete_account_form[confirmDeletion]' => true,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.field-group--invalid .field-errors', 'Podane hasło jest nieprawidłowe.');

        $this->em->clear();
        self::assertNotNull($this->em->find(User::class, $studentId));
    }

    public function testDeleteAccountRequiresConfirmation(): void
    {
        $student = $this->createUser('uczen4@szkola.pl', UserRole::Student, 'PrawidloweHaslo#1!');
        $this->em->persist($student);
        $this->em->flush();
        $studentId = $student->getId();

        $this->client->loginUser($student);
        $this->client->request('GET', '/account');

        $this->client->submitForm('Usuń konto wraz z danymi', [
            'delete_account_form[currentPassword]' => 'PrawidloweHaslo#1!',
            'delete_account_form[confirmDeletion]' => false,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.field-errors', 'Potwierdź trwałe usunięcie konta i danych.');

        $this->em->clear();
        self::assertNotNull($this->em->find(User::class, $studentId));
    }

    private function createUser(string $email, UserRole $role, string $plainPassword): User
    {
        $now = new \DateTimeImmutable();
        $user = (new User())
            ->setEmail($email)
            ->setRole($role)
            ->setFirstName('Test')
            ->setLastName('Użytkownik')
            ->setTermsAcceptedAt($now)
            ->setPrivacyAcceptedAt($now)
            ->setCookiesAcceptedAt($now)
            ->setCreatedAt($now);

        return $user->setPassword($this->hasher->hashPassword($user, $plainPassword));
    }
}
