<?php

namespace App\Controller;

use App\Dto\ObservationsInput;
use App\Entity\Category;
use App\Security\Voter\OwnerVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ObservationController extends AbstractController
{
    #[Route('/categories/{id}/observations', methods: ['PUT'])]
    #[IsCsrfTokenValid('observations', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[IsGranted(OwnerVoter::OWNER, subject: 'category', statusCode: Response::HTTP_NOT_FOUND)]
    public function update(Category $category, #[MapRequestPayload] ObservationsInput $input, EntityManagerInterface $em): Response
    {
        $observations = [];
        foreach ($category->getObservations() as $observation) {
            $observations[$observation->getUser()->getId()] = $observation;
        }

        $errors = [];
        foreach ($input->observations as $studentId => $grade) {
            if (!isset($observations[$studentId])) {
                $errors[$studentId] = 'Uczeń nie jest przypisany do tej kategorii.';
            } elseif (null !== $grade && ($grade < 0 || $grade > $category->getMaxScore())) {
                $errors[$studentId] = \sprintf('Obserwacja musi być od 0 do %s.', $category->getMaxScore());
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
}
