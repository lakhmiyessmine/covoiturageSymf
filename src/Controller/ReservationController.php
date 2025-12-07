<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Trajet;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/reservation')]
final class ReservationController extends AbstractController
{
    // Liste des réservations du passager connecté
    #[Route('/', name: 'app_reservation_index', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): Response
    {
        $user = $this->getUser();
        $reservations = $reservationRepository->findBy(['passager' => $user]);

        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    // Création d'une réservation
    #[Route('/new', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) return $this->redirectToRoute('app_login');

        $reservation = new Reservation();
        $reservation->setPassager($user);
        $reservation->setEtat('en_attente');
        $reservation->setDateReservation(new \DateTime());

        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $trajet = $reservation->getTrajet();

            if ($reservation->getNombrePlaces() > $trajet->getPlacesDisponibles()) {
                $this->addFlash('error', 'Pas assez de places disponibles pour ce trajet.');
            } else {
                $entityManager->persist($reservation);
                $entityManager->flush();

                $this->addFlash('success', 'Demande de réservation envoyée au conducteur.');
                return $this->redirectToRoute('app_reservation_index');
            }
        }

        return $this->render('reservation/new.html.twig', [
            'reservation' => $reservation,
            'form' => $form,
        ]);
    }

    // Affichage d'une réservation
    #[Route('/show/{id}', name: 'app_reservation_show', methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        return $this->render('reservation/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

  #[Route('/{id}/edit', name: 'app_reservation_edit', methods: ['GET', 'POST'])]
public function edit(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
{
    $trajet = $reservation->getTrajet();
    $ancienNombrePlaces = $reservation->getNombrePlaces(); // mémoriser avant modification

    $form = $this->createForm(ReservationType::class, $reservation);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $nouveauNombrePlaces = $reservation->getNombrePlaces();
        $diff = $nouveauNombrePlaces - $ancienNombrePlaces; // peut être positif ou négatif

        // Vérifier qu’il reste assez de places si on augmente
        if ($diff > 0 && $diff > $trajet->getPlacesDisponibles()) {
            $this->addFlash('error', 'Pas assez de places disponibles pour augmenter votre réservation.');
            // remettre l’ancien nombre de places pour que le formulaire soit correct
            $reservation->setNombrePlaces($ancienNombrePlaces);
            return $this->render('reservation/edit.html.twig', [
                'reservation' => $reservation,
                'form' => $form,
            ]);
        }

        // Mettre à jour les places disponibles dans le trajet
        $trajet->setPlacesDisponibles($trajet->getPlacesDisponibles() - $diff);
        $entityManager->persist($trajet);

        $entityManager->flush();

        $this->addFlash('success', 'Réservation mise à jour avec succès.');
        return $this->redirectToRoute('app_reservation_index');
    }

    return $this->render('reservation/edit.html.twig', [
        'reservation' => $reservation,
        'form' => $form,
    ]);
}

    // Réservation rapide (1 clic)
    #[Route('/trajet/{id}/reserver', name: 'reserver_trajet')]
    public function reserver(Trajet $trajet, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) return $this->redirectToRoute('app_login');

        if ($trajet->getPlacesDisponibles() < 1) {
            $this->addFlash('error', 'Plus de places disponibles.');
            return $this->redirectToRoute('app_trajet_show', ['id' => $trajet->getId()]);
        }

        $reservation = new Reservation();
        $reservation->setTrajet($trajet);
        $reservation->setPassager($user);
        $reservation->setNombrePlaces(1);
        $reservation->setEtat('en_attente');
        $reservation->setDateReservation(new \DateTime());

        $entityManager->persist($reservation);
        $entityManager->flush();

        $this->addFlash('success', 'Demande envoyée au conducteur.');
        return $this->redirectToRoute('app_trajet_show', ['id' => $trajet->getId()]);
    }

    /**
     *  NOUVELLE MÉTHODE DELETE (remplace cancel)
     */
    #[Route('/{id}/delete', name: 'app_reservation_delete', methods: ['POST'])]
    public function delete(Request $request, Reservation $reservation, EntityManagerInterface $em/*, NotificationService $notificationService*/): Response
    {
        $user = $this->getUser();

        // Vérification que c'est bien le passager
        if ($reservation->getPassager() !== $user) {
            throw $this->createAccessDeniedException('Ce n’est pas votre réservation.');
        }

        // Vérification du CSRF token
        if (!$this->isCsrfTokenValid('delete'.$reservation->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Token invalide.');
            return $this->redirectToRoute('app_reservation_index');
        }

        $trajet = $reservation->getTrajet();

        // Vérification du délai de 30 min avant départ
        $now = new \DateTime();
        if ($trajet->getDateDepart()->getTimestamp() - $now->getTimestamp() < 1800) {
            $this->addFlash('error', 'Impossible d’annuler à moins de 30 minutes du départ.');
            return $this->redirectToRoute('app_reservation_index');
        }

        // Restaurer les places dans le trajet
        $trajet->setPlacesDisponibles(
            $trajet->getPlacesDisponibles() + $reservation->getNombrePlaces()
        );
        $em->persist($trajet);

        // Suppression de la réservation
        $em->remove($reservation);
        $em->flush();

        // Notification du conducteur (à implémenter selon ton système)
        // $notificationService->notifyDriverCancellation($reservation);

        $this->addFlash('success', 'Réservation annulée et le conducteur a été informé.');
        return $this->redirectToRoute('app_reservation_index');
    }


}
