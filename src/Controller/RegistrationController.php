<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
        CsrfTokenManagerInterface $csrf
    ): Response {

        // Si l'utilisateur est déjà connecté
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        if ($request->isMethod('POST')) {

            $token = new CsrfToken(
                'register',
                $request->request->getString('_token')
            );

            if (!$csrf->isTokenValid($token)) {
                throw $this->createAccessDeniedException();
            }

            $name = trim($request->request->getString('fullName'));

            $email = mb_strtolower(trim(
                $request->request->getString('email')
            ));

            $password = $request->request->getString('password');
            $confirm = $request->request->getString('confirmPassword');
            $passwordValid = strlen($password) >= 8
                && preg_match('/[A-Z]/', $password) === 1
                && preg_match('/[a-z]/', $password) === 1
                && preg_match('/[0-9]/', $password) === 1
                && preg_match('/[^A-Za-z0-9]/', $password) === 1;

            $existing = $em->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if (
                $name === '' ||
                strlen($name) > 100 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                $password !== $confirm ||
                $existing
            ) {
                $this->addFlash(
                    'danger',
                    'Informations invalides ou adresse email déjà utilisée.'
                );
            } elseif (!$passwordValid) {
                $this->addFlash(
                    'danger',
                    'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un symbole.'
                );
            } else {

                $user = new User();

                $user->setFullName($name);
                $user->setEmail($email);

                $user->setPassword(
                    $hasher->hashPassword($user, $password)
                );

                $user->setRoles(['ROLE_USER']);

                $em->persist($user);
                $em->flush();

                $this->addFlash(
                    'success',
                    'Votre compte a été créé avec succès. Vous pouvez maintenant vous connecter.'
                );

                return $this->redirectToRoute('app_register_success');
            }
        }

        return $this->render('registration/register.html.twig');
    }

    #[Route('/register/success', name: 'app_register_success', methods: ['GET'])]
    public function success(): Response
    {
        return $this->render('registration/success.html.twig', [
            'loginUrl' => $this->generateUrl('app_login'),
        ]);
    }
}
