<?php

namespace App\Controller;

use App\Dto\ObservationsInput;
use App\Entity\Category;
use App\Entity\Observation;
use App\Security\Voter\OwnerVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ObservationController extends AbstractController
{
    #[Route('/categories/{id}/observations', name: 'app_observations', methods: ['GET'])]
    #[IsGranted(OwnerVoter::VIEW, subject: 'category', statusCode: Response::HTTP_NOT_FOUND)]
    public function list(Category $category): JsonResponse
    {
        $observations = $category->getObservations()->toArray();

        if ($this->isGranted(OwnerVoter::OWNER, $category)) {
            return $this->json(['observations' => array_map(fn (Observation $observation) => [
                'student' => [
                    'id' => $observation->getUser()->getId(),
                    'firstName' => $observation->getUser()->getFirstName(),
                    'lastName' => $observation->getUser()->getLastName(),
                ],
            ] + $this->result($observation), $observations)]);
        }

        $own = array_find($observations, fn (Observation $observation) => $observation->getUser() === $this->getUser());
        $group = array_column(array_map($this->result(...), $observations), 'percent');
        $group = array_filter($group, static fn ($percent) => null !== $percent);
        sort($group);

        return $this->json(['own' => $this->result($own), 'group' => $group]);
    }

    #[Route('/categories/{id}/observations', name: 'app_observations_update', methods: ['PUT'])]
    #[IsGranted(OwnerVoter::OWNER, subject: 'category', statusCode: Response::HTTP_NOT_FOUND)]
    #[IsCsrfTokenValid('observations', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function update(Category $category, #[MapRequestPayload] ObservationsInput $input, EntityManagerInterface $em): Response
    {
        $observations = [];
        foreach ($category->getObservations() as $observation) {
            $observations[$observation->getUser()->getId()] = $observation;
        }

        $errors = [];
        foreach ($input->observations as $studentId => $grade) {
            if (!isset($observations[$studentId])) {
                $errors[$studentId] = 'not_assigned';
            } elseif (null !== $grade && ($grade < 0 || $grade > $category->getMaxScore())) {
                $errors[$studentId] = 'out_of_range';
            }
        }

        if ($errors) {
            return $this->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        foreach ($input->observations as $studentId => $grade) {
            $observations[$studentId]
                ->setGrade(null === $grade ? null : (string) $grade)
                ->setUpdatedAt(new \DateTimeImmutable());
        }
        $em->flush();

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    private function result(Observation $observation): array
    {
        $grade = $observation->getGrade();

        return [
            'grade' => null === $grade ? null : (float) $grade,
            'percent' => null === $grade ? null : round($grade / $observation->getCategory()->getMaxScore() * 100, 2),
            'createdAt' => $observation->getCreatedAt(),
            'updatedAt' => $observation->getUpdatedAt(),
        ];
    }
}
