<?php

namespace App\Controller;

use App\Dto\UserRatingInput;
use App\Entity\Category;
use App\Entity\UserRating;
use App\Repository\UserRatingRepository;
use App\Security\Voter\OwnerVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/categories/{id}/rating')]
#[IsGranted(OwnerVoter::RATE, subject: 'category', statusCode: Response::HTTP_NOT_FOUND)]
class UserRatingController extends AbstractController
{
    public function __construct(private UserRatingRepository $ratings)
    {
    }

    #[Route('', name: 'app_rating', methods: ['GET'])]
    public function form(Category $category): Response
    {
        return $this->render('rating/form.html.twig', [
            'category' => $category,
            'current' => $this->find($category)?->getRating(),
        ]);
    }

    #[Route('', name: 'app_rating_save', methods: ['POST'])]
    #[IsCsrfTokenValid('rating', tokenKey: '_csrf_token')]
    public function save(Category $category, #[MapRequestPayload] UserRatingInput $input, EntityManagerInterface $em): Response
    {
        $rating = $this->find($category) ?? (new UserRating())
            ->setCategory($category)
            ->setUser($this->getUser())
            ->setCreatedAt(new \DateTimeImmutable());
        $rating->setRating($input->rating);

        $em->persist($rating);
        $em->flush();

        $this->addFlash('success', 'Ocena została zapisana.');

        return $this->redirectToRoute('app_rating', ['id' => $category->getId()], Response::HTTP_SEE_OTHER);
    }

    private function find(Category $category): ?UserRating
    {
        return $this->ratings->findOneBy(['category' => $category, 'user' => $this->getUser()]);
    }
}
