<?php

namespace App\Controller;

use App\Entity\AdoptionAnimal;
use App\Entity\AdoptionRequest;
use App\Form\AdoptionRequestType;
use App\Repository\AdoptionAnimalRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdoptionController extends AbstractController
{
    #[Route('/adoption', name: 'app_adoption')]
    public function index(AdoptionAnimalRepository $adoptionAnimalRepository): Response
    {
        $animals = $adoptionAnimalRepository->findBy(
            ['status' => 'available'],
            ['createdAt' => 'DESC']
        );

        return $this->render('adoption/index.html.twig', [
            'animals' => $animals,
        ]);
    }

    #[Route('/adoption/{id}/request', name: 'app_adoption_request')]
    public function request(
        AdoptionAnimal $animal,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if ($animal->getStatus() !== 'available') {
            throw $this->createNotFoundException('This animal is not available.');
        }

        $adoptionRequest = new AdoptionRequest();
        $adoptionRequest->setAnimal($animal);

        $form = $this->createForm(AdoptionRequestType::class, $adoptionRequest);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $adoptionRequest->setStatus('pending');
            $adoptionRequest->setCreatedAt(new \DateTimeImmutable());

            $entityManager->persist($adoptionRequest);
            $entityManager->flush();

            $this->addFlash('success', 'Your adoption request has been submitted successfully!');

            return $this->redirectToRoute('app_adoption');
        }

        return $this->render('adoption/request.html.twig', [
            'animal' => $animal,
            'form' => $form,
        ]);
    }
}
