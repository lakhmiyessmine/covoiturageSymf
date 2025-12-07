<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Récupérer le mot de passe en clair depuis le formulaire
            $plainPassword = $form->get('plainPassword')->getData();

            // Hasher le mot de passe
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            // Définir les rôles selon le type d'utilisateur
            if ($user->getTypeUser() === 'conducteur') {
                $user->setRoles(['ROLE_USER', 'ROLE_CONDUCTEUR']);
            } else {
                $user->setRoles(['ROLE_USER', 'ROLE_PASSAGER']);
            }

            $entityManager->persist($user);
            $entityManager->flush();

            // Message flash succès
            $this->addFlash('success', 'Inscription réussie !');

            // Redirection vers la page correspondant au rôle
            if ($user->getTypeUser() === 'conducteur') {
                return $this->redirectToRoute('app_trajet_index');  
            } else {
                return $this->redirectToRoute('app_reservation_index');  
            }
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
