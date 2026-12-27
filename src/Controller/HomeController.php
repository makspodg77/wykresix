<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Observation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(EntityManagerInterface $em): Response
    {
        if ($this->isGranted('ROLE_TEACHER')) {

            $categories = $em->getRepository(Category::class)->findBy(['user' => $this->getUser()], ['testDate' => 'DESC']);

            return $this->render('home/teacher.html.twig', ['categories' => $categories]);
        }


        $observations = $em->getRepository(Observation::class)->findBy(['user' => $this->getUser()], ['id' => 'DESC']);

        return $this->render('home/student.html.twig', ['observations' => $observations]);
    }
}
