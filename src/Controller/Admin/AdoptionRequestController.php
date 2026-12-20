<?php

namespace App\Controller\Admin;

use App\Entity\AdoptionRequest;
use App\Repository\AdoptionRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/adoption/requests')]
final class AdoptionRequestController extends AbstractController
{
    #[Route('/', name: 'admin_adoption_request_index')]
    public function index(AdoptionRequestRepository $repository): Response
    {
        $requests = $repository->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/adoption_request/index.html.twig', [
            'requests' => $requests,
        ]);
    }

    #[Route('/{id}', name: 'admin_adoption_request_show', methods: ['GET'])]
    public function show(AdoptionRequest $adoptionRequest): Response
    {
        return $this->render('admin/adoption_request/show.html.twig', [
            'adoptionRequest' => $adoptionRequest,
        ]);
    }

    #[Route('/{id}/accept', name: 'admin_adoption_request_accept', methods: ['POST'])]
    public function accept(
        AdoptionRequest $adoptionRequest,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'accept' . $adoptionRequest->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException();
        }

        $adoptionRequest->setStatus('accepted');
        $entityManager->flush();

        $this->addFlash('success', 'Adoption request accepted successfully.');

        return $this->redirectToRoute('admin_adoption_request_index');
    }

    #[Route('/{id}/reject', name: 'admin_adoption_request_reject', methods: ['POST'])]
    public function reject(
        AdoptionRequest $adoptionRequest,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'reject' . $adoptionRequest->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException();
        }

        $adoptionRequest->setStatus('rejected');
        $entityManager->flush();

        $this->addFlash('success', 'Adoption request rejected.');

        return $this->redirectToRoute('admin_adoption_request_index');
    }
}
