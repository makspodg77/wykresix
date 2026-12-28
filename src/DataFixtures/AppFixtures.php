<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Observation;
use App\Entity\Subject;
use App\Entity\User;
use App\Entity\UserRating;
use App\Enum\Rating;
use App\Enum\UserRole;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private const PASSWORD = 'Przyklad#2026!';

    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $subjects = [];
        foreach (['Matematyka', 'Język polski', 'Język angielski'] as $name) {
            $manager->persist($subjects[] = (new Subject())->setName($name));
        }

        $manager->persist($teacher = $this->createUser('nauczyciel@example.com', UserRole::Teacher, 'Anna', 'Nowak'));

        $students = [];
        foreach ([['Ala', 'Kowalska'], ['Jan', 'Wiśniewski'], ['Ola', 'Zielińska'], ['Piotr', 'Lewandowski'], ['Zofia', 'Dąbrowska']] as $i => [$firstName, $lastName]) {
            $manager->persist($students[] = $this->createUser('uczen'.($i + 1).'@example.com', UserRole::Student, $firstName, $lastName));
        }

        $this->createCategory($manager, $teacher, $subjects[0], 'Ułamki zwykłe', '2026-12-01', '20', $students,
            ['18', '9.5', '14', '20', null],
            [Rating::Happy, Rating::Sad, Rating::Neutral, Rating::Happy],
        );
        $this->createCategory($manager, $teacher, $subjects[1], 'Czytanie ze zrozumieniem', '2026-12-15', '50', $students,
            ['41', '33', '27.5', '46', '38'],
            [Rating::Neutral, Rating::Happy, Rating::Sad],
        );

        $manager->flush();
    }

    /**
     * @param User[]              $students
     * @param array<string|null>  $grades   one grade per student
     * @param Rating[]            $ratings  ratings of the first students
     */
    private function createCategory(ObjectManager $manager, User $teacher, Subject $subject, string $name, string $testDate, string $maxScore, array $students, array $grades, array $ratings): void
    {
        $date = new \DateTimeImmutable($testDate);
        $manager->persist($category = (new Category())
            ->setName($name)
            ->setSubject($subject)
            ->setUser($teacher)
            ->setTestDate($date)
            ->setMaxScore($maxScore)
            ->setCreatedAt($date)
            ->setUpdatedAt($date));

        foreach ($students as $i => $student) {
            $manager->persist((new Observation())
                ->setCategory($category)
                ->setUser($student)
                ->setGrade($grades[$i])
                ->setCreatedAt($date)
                ->setUpdatedAt($date));
        }

        foreach ($ratings as $i => $rating) {
            $manager->persist((new UserRating())
                ->setCategory($category)
                ->setUser($students[$i])
                ->setRating($rating)
                ->setCreatedAt($date));
        }
    }

    private function createUser(string $email, UserRole $role, string $firstName, string $lastName): User
    {
        $now = new \DateTimeImmutable();
        $user = (new User())
            ->setEmail($email)
            ->setRole($role)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setTermsAcceptedAt($now)
            ->setPrivacyAcceptedAt($now)
            ->setCookiesAcceptedAt($now)
            ->setCreatedAt($now);

        return $user->setPassword($this->passwordHasher->hashPassword($user, self::PASSWORD));
    }
}
