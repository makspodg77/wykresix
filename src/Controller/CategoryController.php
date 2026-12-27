<?php

namespace App\Controller;

use App\Dto\CategoryInput;
use App\Entity\Category;
use App\Entity\Subject;
use App\Security\Voter\OwnerVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/categories')]
#[IsGranted('ROLE_TEACHER')]
class CategoryController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em)
    {
    }


    #[Route('/new', name: 'app_category_new_form', methods: ['GET'])]
    public function newForm(): Response
    {
        return $this->form(null);
    }


    #[Route('/{id}/edit', name: 'app_category_edit_form', methods: ['GET'])]
    #[IsGranted(OwnerVoter::OWNER, subject: 'category', statusCode: Response::HTTP_NOT_FOUND)]
    public function editForm(Category $category): Response
    {
        return $this->form($category);
    }

    #[Route('', methods: ['POST'])]
    #[IsCsrfTokenValid('category', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function create(#[MapRequestPayload] CategoryInput $input): JsonResponse
    {
        $category = (new Category())
            ->setUser($this->getUser())
            ->setCreatedAt(new \DateTimeImmutable());

        return $this->save($category, $input, Response::HTTP_CREATED);
    }


    #[Route('/{id}', methods: ['PUT'])]
    #[IsCsrfTokenValid('category', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[IsGranted(OwnerVoter::OWNER, subject: 'category', statusCode: Response::HTTP_NOT_FOUND)]
    public function edit(Category $category, #[MapRequestPayload] CategoryInput $input): JsonResponse
    {
        return $this->save($category, $input, Response::HTTP_OK);
    }


    #[Route('/{id}', methods: ['DELETE'])]
    #[IsCsrfTokenValid('category', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[IsGranted(OwnerVoter::OWNER, subject: 'category', statusCode: Response::HTTP_NOT_FOUND)]
    public function delete(Category $category, Request $request): JsonResponse
    {
        if (true !== ($request->getPayload()->all()['confirm'] ?? null)) {
            return $this->error('confirm', 'Potwierdź usunięcie diagnozy.');
        }

        $this->em->remove($category);
        $this->em->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function save(Category $category, CategoryInput $input, int $status): JsonResponse
    {
        foreach ($category->getObservations() as $observation) {
            if ($observation->getGrade() > $input->maxScore) {
                return $this->error('maxScore', 'Maksimum nie może być niższe niż wpisany już wynik.');
            }
        }

        $category
            ->setName(trim($input->name))
            ->setSubject($this->subject($input->subject))
            ->setTestDate(new \DateTimeImmutable($input->testDate))
            ->setMaxScore((string) $input->maxScore)
            ->setUpdatedAt(new \DateTimeImmutable());

        $this->em->persist($category);
        $this->em->flush();

        return $this->json(['id' => $category->getId()], $status);
    }

    private function form(?Category $category): Response
    {
        return $this->render('category/form.html.twig', [
            'category' => $category,
            'subjects' => $this->em->getRepository(Subject::class)->findBy([], ['name' => 'ASC']),
        ]);
    }


    private function subject(string $name): Subject
    {
        $name = trim($name);
        foreach ($this->em->getRepository(Subject::class)->findAll() as $subject) {
            if (mb_strtolower($subject->getName()) === mb_strtolower($name)) {
                return $subject;
            }
        }

        $subject = (new Subject())->setName($name);
        $this->em->persist($subject);

        return $subject;
    }

    private function error(string $field, string $message): JsonResponse
    {
        return $this->json(
            ['violations' => [['propertyPath' => $field, 'title' => $message]]],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
