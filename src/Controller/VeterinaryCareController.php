<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class VeterinaryCareController extends AbstractController
{
    #[Route('/veterinary/care', name: 'app_veterinary_care')]
    public function index(): Response
    {
        return $this->render('veterinary_care/index.html.twig', [
            'controller_name' => 'VeterinaryCareController',
        ]);
    }
}
