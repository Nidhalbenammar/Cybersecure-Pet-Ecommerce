<?php
namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    public function onAuthenticationSuccess(
        Request $request,
        TokenInterface $token
    ): RedirectResponse {
        $session = $request->getSession();
        $targetPath = $request->request->get('_target_path');

        if (!is_string($targetPath) || $targetPath === '') {
            $targetPath = $session->get('_security.main.target_path');
        }

        if (is_string($targetPath) && str_starts_with($targetPath, '/') && !str_starts_with($targetPath, '//')) {
            $session->remove('_security.main.target_path');
            $blockedTargets = ['/login', '/cart/add/', '/cart/update/', '/cart/remove/', '/cart/confirm'];
            $isBlocked = false;
            foreach ($blockedTargets as $blockedTarget) {
                if (str_starts_with($targetPath, $blockedTarget)) {
                    $isBlocked = true;
                    break;
                }
            }
            if (!$isBlocked) {
                return new RedirectResponse($targetPath);
            }
        }

        if (in_array('ROLE_ADMIN', $token->getRoleNames(), true)) {
            return new RedirectResponse(
                $this->urlGenerator->generate('app_admin_dashboard')
            );
        }

        return new RedirectResponse(
            $this->urlGenerator->generate('app_home')
        );
    }
}