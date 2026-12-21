<?php

namespace App\Controller;

use App\Dto\ChartInput;
use App\Entity\Category;
use App\Entity\Chart;
use App\Security\Voter\OwnerVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/charts')]
class ChartController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('', methods: ['POST'])]
    #[IsCsrfTokenValid('chart', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function create(#[MapRequestPayload] ChartInput $input): JsonResponse
    {
        $chart = (new Chart())->setCreatedAt(new \DateTimeImmutable());
        $this->apply($input, $chart);
        $this->em->persist($chart);
        $this->em->flush();

        return $this->json(['id' => $chart->getId()], Response::HTTP_CREATED);
    }

    #[Route('/{id}', methods: ['GET'])]
    #[IsGranted(OwnerVoter::OWNER, subject: 'chart', statusCode: Response::HTTP_NOT_FOUND)]
    public function show(Chart $chart): JsonResponse
    {
        $labels = $values = [];
        foreach ($chart->getCategory()->getObservations() as $observation) {
            if (null !== $observation->getGrade()) {
                $labels[] = $observation->getUser()->getFirstName().' '.$observation->getUser()->getLastName();
                $values[] = round($observation->getGrade() / $chart->getCategory()->getMaxScore() * 100, 2);
            }
        }

        return $this->json([
            'id' => $chart->getId(),
            'name' => $chart->getName(),
            'type' => $chart->getType(),
            'title' => $chart->getTitle(),
            'xAxisLabel' => $chart->getXAxisLabel(),
            'yAxisLabel' => $chart->getYAxisLabel(),
            'showLegend' => $chart->isShowLegend(),
            'labels' => $labels,
            'values' => $values,
        ]);
    }

    #[Route('/{id}', methods: ['PUT'])]
    #[IsCsrfTokenValid('chart', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[IsGranted(OwnerVoter::OWNER, subject: 'chart', statusCode: Response::HTTP_NOT_FOUND)]
    public function edit(Chart $chart, #[MapRequestPayload] ChartInput $input): Response
    {
        $this->apply($input, $chart);
        $this->em->flush();

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/{id}', methods: ['DELETE'])]
    #[IsCsrfTokenValid('chart', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[IsGranted(OwnerVoter::OWNER, subject: 'chart', statusCode: Response::HTTP_NOT_FOUND)]
    public function delete(Chart $chart): Response
    {
        $this->em->remove($chart);
        $this->em->flush();

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    private function apply(ChartInput $input, Chart $chart): void
    {
        $category = $this->em->find(Category::class, $input->categoryId);
        if (!$this->isGranted(OwnerVoter::OWNER, $category)) {
            throw $this->createNotFoundException();
        }

        $chart
            ->setCategory($category)
            ->setName($input->name)
            ->setType($input->type)
            ->setTitle($input->title)
            ->setXAxisLabel($input->xAxisLabel)
            ->setYAxisLabel($input->yAxisLabel)
            ->setShowLegend($input->showLegend)
            ->setUpdatedAt(new \DateTimeImmutable());
    }
}
