<?php

namespace App\Controller\Admin;

use App\Entity\AdoptionAnimal;
use App\Form\AdoptionAnimalType;
use App\Repository\AdoptionAnimalRepository;
use App\Repository\AdoptionRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/adoption/animals')]
final class AdoptionAnimalController extends AbstractController
{
    #[Route('/', name: 'admin_adoption_animal_index')]
    public function index(AdoptionAnimalRepository $repository): Response
    {
        $animals = $repository->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/adoption_animal/index.html.twig', [
            'animals' => $animals,
        ]);
    }

    #[Route('/new', name: 'admin_adoption_animal_new')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $animal = new AdoptionAnimal();

        $form = $this->createForm(AdoptionAnimalType::class, $animal);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('imageFile')->getData();

            if ($imageFile) {
                $originalFilename = pathinfo(
                    $imageFile->getClientOriginalName(),
                    PATHINFO_FILENAME
                );

                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();

                $uploadsDirectory = $this->getParameter('kernel.project_dir') . '/public/uploads/adoption';

                $imageFile->move($uploadsDirectory, $newFilename);

                $animal->setImage('uploads/adoption/' . $newFilename);
            }

            $animal->setCreatedAt(new \DateTimeImmutable());

            $entityManager->persist($animal);
            $entityManager->flush();

            $this->addFlash('success', 'Animal added successfully!');

            return $this->redirectToRoute('admin_adoption_animal_index');
        }

        return $this->render('admin/adoption_animal/new.html.twig', [
            'animal' => $animal,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_adoption_animal_edit')]
    public function edit(
        AdoptionAnimal $animal,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $form = $this->createForm(AdoptionAnimalType::class, $animal);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('imageFile')->getData();

            if ($imageFile) {
                $originalFilename = pathinfo(
                    $imageFile->getClientOriginalName(),
                    PATHINFO_FILENAME
                );

                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();

                $uploadsDirectory = $this->getParameter('kernel.project_dir') . '/public/uploads/adoption';

                $imageFile->move($uploadsDirectory, $newFilename);

                $animal->setImage('uploads/adoption/' . $newFilename);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Animal updated successfully!');

            return $this->redirectToRoute('admin_adoption_animal_index');
        }

        return $this->render('admin/adoption_animal/edit.html.twig', [
            'animal' => $animal,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_adoption_animal_delete', methods: ['POST'])]
    public function delete(
        AdoptionAnimal $animal,
        Request $request,
        AdoptionRequestRepository $requestRepository,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete' . $animal->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException();
        }

        if ($requestRepository->count(['animal' => $animal]) > 0) {
            $this->addFlash('warning', 'This animal has adoption requests and cannot be deleted. You can mark it as unavailable instead.');

            return $this->redirectToRoute('admin_adoption_animal_index');
        }

        $entityManager->remove($animal);
        $entityManager->flush();

        $this->addFlash('success', 'Animal deleted successfully!');

        return $this->redirectToRoute('admin_adoption_animal_index');
    }
}
