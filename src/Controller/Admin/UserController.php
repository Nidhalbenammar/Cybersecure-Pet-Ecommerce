<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[Route('/admin/users', name: 'admin_user_')]
final class UserController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $users = $entityManager
            ->getRepository(User::class)
            ->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/user/index.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(
        User $user,
        Request $request,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrfTokenManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            $token = new CsrfToken(
                'edit_user_'.$user->getId(),
                $request->request->get('_token')
            );

            if (!$csrfTokenManager->isTokenValid($token)) {
                throw $this->createAccessDeniedException();
            }

            $fullName = trim($request->request->get('fullName', ''));
            $email = trim($request->request->get('email', ''));

            if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->addFlash('danger', 'Veuillez vérifier le nom et l’adresse email.');

                return $this->redirectToRoute('admin_user_edit', [
                    'id' => $user->getId(),
                ]);
            }

            $existingUser = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => mb_strtolower($email)]);

            if ($existingUser !== null && $existingUser !== $user) {
                $this->addFlash('danger', 'Cette adresse email est déjà utilisée.');

                return $this->redirectToRoute('admin_user_edit', [
                    'id' => $user->getId(),
                ]);
            }

            $user->setFullName($fullName);
            $user->setEmail($email);

            // L'administrateur ne peut pas retirer son propre rôle.
            if ($this->getUser() !== $user) {
                $role = $request->request->get('role');

                $user->setRoles(
                    $role === 'ROLE_ADMIN'
                        ? ['ROLE_ADMIN']
                        : ['ROLE_USER']
                );
            }

            $entityManager->flush();

            $this->addFlash('success', 'Utilisateur modifié avec succès.');

            return $this->redirectToRoute('admin_user_index');
        }

        return $this->render('admin/user/edit.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        User $user,
        Request $request,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrfTokenManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $token = new CsrfToken(
            'delete_user_'.$user->getId(),
            $request->request->get('_token')
        );

        if (!$csrfTokenManager->isTokenValid($token)) {
            throw $this->createAccessDeniedException();
        }

        if ($this->getUser() === $user) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');

            return $this->redirectToRoute('admin_user_index');
        }

        $entityManager->remove($user);
        $entityManager->flush();

        $this->addFlash('success', 'Utilisateur supprimé avec succès.');

        return $this->redirectToRoute('admin_user_index');
    }
}
