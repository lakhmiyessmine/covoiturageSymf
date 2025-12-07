<?php

namespace App\Controller;

use App\Entity\Trajet;
use App\Form\TrajetType;
use App\Repository\TrajetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/trajet')]
final class TrajetController extends AbstractController
{
    // Liste des trajets du conducteur
    #[Route('/', name: 'app_trajet_index', methods: ['GET'])]
    public function index(TrajetRepository $trajetRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CONDUCTEUR');

        $user = $this->getUser();
        $trajets = $trajetRepository->findBy(['conducteur' => $user]);

        return $this->render('trajet/index.html.twig', [
            'trajets' => $trajets,
        ]);
    }

    // Créer un nouveau trajet
    #[Route('/new', name: 'app_trajet_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CONDUCTEUR');

        $trajet = new Trajet();
        $trajet->setConducteur($this->getUser());

        $form = $this->createForm(TrajetType::class, $trajet);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($trajet);
            $entityManager->flush();

            $this->addFlash('success', 'Trajet créé avec succès !');

            return $this->redirectToRoute('app_trajet_index');
        }

        return $this->render('trajet/new.html.twig', [
            'trajet' => $trajet,
            'form' => $form,
        ]);
    }

    // Afficher un trajet
    #[Route('/{id}', name: 'app_trajet_show', methods: ['GET'])]
    public function show(Trajet $trajet): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CONDUCTEUR');

        if ($trajet->getConducteur() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Tu n’as pas le droit de voir ce trajet.');
        }

        return $this->render('trajet/show.html.twig', [
            'trajet' => $trajet,
        ]);
    }

    // Modifier un trajet
    #[Route('/{id}/edit', name: 'app_trajet_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Trajet $trajet, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CONDUCTEUR');

        if ($trajet->getConducteur() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Tu ne peux pas éditer ce trajet.');
        }

        $form = $this->createForm(TrajetType::class, $trajet);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Trajet modifié avec succès !');

            return $this->redirectToRoute('app_trajet_index');
        }

        return $this->render('trajet/edit.html.twig', [
            'trajet' => $trajet,
            'form' => $form,
        ]);
    }

    // Supprimer un trajet
    #[Route('/{id}', name: 'app_trajet_delete', methods: ['POST'])]
    public function delete(Request $request, Trajet $trajet, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CONDUCTEUR');

        if ($trajet->getConducteur() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Tu ne peux pas supprimer ce trajet.');
        }

        if ($this->isCsrfTokenValid('delete'.$trajet->getId(), $request->request->get('_token'))) {
            $entityManager->remove($trajet);
            $entityManager->flush();
            $this->addFlash('success', 'Trajet supprimé avec succès !');
        }

        return $this->redirectToRoute('app_trajet_index');
    }
}
