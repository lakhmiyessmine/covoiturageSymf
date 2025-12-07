<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        // Si utilisateur non connecté → login
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        // Redirection selon le rôle
        if ($this->isGranted('ROLE_CONDUCTEUR')) {
            return $this->redirectToRoute('app_trajet_index');
        }

        if ($this->isGranted('ROLE_PASSAGER')) {
            return $this->redirectToRoute('app_reservation_index');
        }

        // Si utilisateur connecté mais sans rôle (rare)
        return $this->redirectToRoute('app_login');
    }
}
