<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Si déjà connecté → redirection selon le rôle
        if ($this->getUser()) {

            if ($this->isGranted('ROLE_CONDUCTEUR')) {
                return $this->redirectToRoute('conducteur_home');
            }

            if ($this->isGranted('ROLE_PASSAGER')) {
                return $this->redirectToRoute('passager_home');
            }

            // Sécurité supplémentaire
            return $this->redirectToRoute('app_home');
        }

        // récupérer l'éventuelle erreur de login
        $error = $authenticationUtils->getLastAuthenticationError();
        // dernier email utilisé
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('Ce code ne s’exécute jamais : Symfony gère ça automatiquement.');
    }
}
