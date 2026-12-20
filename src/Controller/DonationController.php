<?php

namespace App\Controller;

use App\Entity\Donation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/donations')]
class DonationController extends AbstractController
{
    #[Route('', name: 'donation_index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $donations = $entityManager->getRepository(Donation::class)
            ->findBy(['user' => $this->getUser()], ['createdAt' => 'DESC']);

        return $this->render('donation/index.html.twig', [
            'donations' => $donations,
        ]);
    }

    #[Route('/new', name: 'donation_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('donation', $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $type = $request->request->get('type');

            if (!in_array($type, ['money', 'food', 'accessories'], true)) {
                $this->addFlash('danger', 'Please choose a valid donation type.');
                return $this->redirectToRoute('donation_new');
            }

            $donation = new Donation();
            $donation->setUser($this->getUser());
            $donation->setType($type);
            $donation->setMessage(trim((string) $request->request->get('message')) ?: null);

            if ($type === 'money') {
                $amount = $request->request->get('amount');

                if (!is_numeric($amount) || (float) $amount <= 0) {
                    $this->addFlash('danger', 'Please enter a valid amount.');
                    return $this->redirectToRoute('donation_new');
                }

                $donation->setAmount((string) $amount);
            }

            if ($type === 'accessories') {
                $name = trim((string) $request->request->get('accessoryName'));
                $condition = $request->request->get('itemCondition');
                $photo = $request->files->get('photo');

                if ($name === '' || !in_array($condition, ['new', 'very_good', 'good', 'used'], true) || !$photo) {
                    $this->addFlash('danger', 'Please complete all accessory fields and upload a photo.');
                    return $this->redirectToRoute('donation_new');
                }

                if (!in_array($photo->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)
                    || $photo->getSize() > 5 * 1024 * 1024) {
                    $this->addFlash('danger', 'Photo must be JPG, PNG or WEBP and maximum 5 MB.');
                    return $this->redirectToRoute('donation_new');
                }

                $originalName = pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME);
                $safeName = $slugger->slug($originalName);
                $newFilename = $safeName . '-' . bin2hex(random_bytes(6)) . '.' . $photo->guessExtension();

                try {
                    $photo->move($this->getParameter('kernel.project_dir') . '/public/uploads/donations', $newFilename);
                } catch (FileException) {
                    $this->addFlash('danger', 'Unable to upload the photo.');
                    return $this->redirectToRoute('donation_new');
                }

                $donation->setAccessoryName($name);
                $donation->setItemCondition($condition);
                $donation->setPhotoFilename($newFilename);
            }

            if ($type === 'food') {
                $category = $request->request->get('foodCategory');
                $animal = $request->request->get('animal');
                $quantity = trim((string) $request->request->get('quantity'));
                $unit = $request->request->get('unit');

                if (!in_array($category, ['dry', 'wet', 'treats', 'other'], true)
                    || !in_array($animal, ['dog', 'cat', 'bird', 'other'], true)
                    || !is_numeric($quantity) || (float) $quantity <= 0
                    || !in_array($unit, ['kg', 'g', 'bags', 'cans', 'boxes'], true)) {
                    $this->addFlash('danger', 'Please complete all food donation fields correctly.');
                    return $this->redirectToRoute('donation_new');
                }

                $donation->setFoodCategory($category);
                $donation->setAnimal($animal);
                $donation->setQuantity($quantity);
                $donation->setUnit($unit);
            }

            $entityManager->persist($donation);
            $entityManager->flush();

            $this->addFlash('success', 'Your donation has been submitted successfully.');

            return $this->redirectToRoute('donation_index');
        }

        return $this->render('donation/new.html.twig');
    }
}
