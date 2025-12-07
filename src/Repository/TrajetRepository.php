<?php

namespace App\Repository;

use App\Entity\Trajet;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Trajet>
 */
class TrajetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Trajet::class);
    }

    /**
     * Recherche des trajets selon ville de départ, ville d'arrivée
     * et avec au moins une place disponible
     *
     * @param string|null $villeDepart
     * @param string|null $villeArrivee
     * @return Trajet[]
     */
    public function search(?string $villeDepart, ?string $villeArrivee): array
    {
        $qb = $this->createQueryBuilder('t');

        if ($villeDepart) {
            $qb->andWhere('t.villeDepart LIKE :depart')
               ->setParameter('depart', '%'.$villeDepart.'%');
        }

        if ($villeArrivee) {
            $qb->andWhere('t.villeArrivee LIKE :arrivee')
               ->setParameter('arrivee', '%'.$villeArrivee.'%');
        }

        // Filtrer les trajets avec au moins une place disponible
        $qb->andWhere('t.placesDisponibles > 0');

        return $qb->orderBy('t.dateDepart', 'ASC')
                  ->getQuery()
                  ->getResult();
    }
}
