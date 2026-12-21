<?php

namespace App\Controller\Admin;

use App\Entity\Donation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/donations', name: 'admin_donation_')]
class DonationAdminController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $donations = $entityManager
            ->getRepository(Donation::class)
            ->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/donation/index.html.twig', [
            'donations' => $donations,
        ]);
    }

    #[Route('/{id}/status', name: 'status', methods: ['POST'])]
    public function updateStatus(
        Donation $donation,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $status = $request->request->get('status');
        $token = $request->request->get('_token');

        if (!$this->isCsrfTokenValid('donation_status_' . $donation->getId(), $token)) {
            throw $this->createAccessDeniedException();
        }

        $allowedStatuses = ['pending', 'approved', 'rejected', 'completed'];

        if (in_array($status, $allowedStatuses, true)) {
            $donation->setStatus($status);
            $entityManager->flush();
            $this->addFlash('success', 'Donation status updated successfully.');
        }

        return $this->redirectToRoute('admin_donation_index');
    }
}
