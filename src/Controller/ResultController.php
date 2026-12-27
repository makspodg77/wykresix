<?php

namespace App\Controller;

use App\Entity\Category;
use App\Security\Voter\OwnerVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ResultController extends AbstractController
{
    #[Route('/categories/{id}/results', name: 'app_results', methods: ['GET'])]
    #[IsGranted('ROLE_TEACHER')]
    #[IsGranted(OwnerVoter::OWNER, subject: 'category', statusCode: Response::HTTP_NOT_FOUND)]
    public function form(Category $category): Response
    {
        return $this->render('result/form.html.twig', ['category' => $category]);
    }

    #[Route('/categories/{id}', name: 'app_diagnosis_show', methods: ['GET'])]
    #[IsGranted('ROLE_TEACHER')]
    #[IsGranted(OwnerVoter::OWNER, subject: 'category', statusCode: Response::HTTP_NOT_FOUND)]
    public function show(Category $category): Response
    {
        return $this->render('result/list.html.twig', ['category' => $category]);
    }
}
