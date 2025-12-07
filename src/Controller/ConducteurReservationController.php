<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use App\Repository\TrajetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/conducteur/reservation')]
final class ConducteurReservationController extends AbstractController
{
    #[Route('/demandes', name: 'conducteur_demandes')]
    public function demandes(
        TrajetRepository $trajetRepository,
        ReservationRepository $reservationRepository
    ): Response
    {
        $conducteur = $this->getUser();
        $this->denyAccessUnlessGranted('ROLE_CONDUCTEUR');

        // Tous les trajets du conducteur
        $trajets = $trajetRepository->findBy(['conducteur' => $conducteur]);

        // Ids des trajets
        $trajetIds = array_map(fn($t) => $t->getId(), $trajets);

        // Réservations en attente pour ces trajets
        $demandes = $reservationRepository->findBy([
            'etat' => 'en_attente',
            'trajet' => $trajetIds
        ]);

        return $this->render('conducteur/demandes.html.twig', [
            'trajets' => $trajets,
            'demandes' => $demandes,
        ]);
    }

    #[Route('/{id}/action', name: 'conducteur_reservation_action', methods: ['POST'])]
    public function action(Request $request, Reservation $reservation, EntityManagerInterface $em): Response
    {
        $conducteur = $this->getUser();

        if ($reservation->getTrajet()->getConducteur() !== $conducteur) {
            throw $this->createAccessDeniedException('Ce n’est pas votre trajet.');
        }

        $action = $request->request->get('action');

        // CONFIRMATION
        if ($action === 'confirmer') {

            $trajet = $reservation->getTrajet();

            // Vérifier si places suffisantes
            if ($trajet->getPlacesDisponibles() < $reservation->getNombrePlaces()) {
                $this->addFlash('error', 'Pas assez de places pour confirmer.');
                return $this->redirectToRoute('conducteur_demandes');
            }

            // Réduire places ici
            $trajet->setPlacesDisponibles(
                $trajet->getPlacesDisponibles() - $reservation->getNombrePlaces()
            );

            $reservation->setEtat('confirmée');

            $em->persist($trajet);
            $em->flush();

            $this->addFlash('success', 'Réservation confirmée !');
        }

        // SUPPRESSION
        elseif ($action === 'supprimer') {

            $trajet = $reservation->getTrajet();

            // Restaurer places uniquement si elle était confirmée
            if ($reservation->getEtat() === 'confirmée') {
                $trajet->setPlacesDisponibles(
                    $trajet->getPlacesDisponibles() + $reservation->getNombrePlaces()
                );
            }

            $em->remove($reservation);
            $em->persist($trajet);
            $em->flush();

            $this->addFlash('success', 'Réservation supprimée.');
        }

        return $this->redirectToRoute('conducteur_demandes');
    }
}
