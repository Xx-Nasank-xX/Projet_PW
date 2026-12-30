<?php

namespace App\Repository;

use App\Entity\Coeur;
use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Coeur>
 */
class CoeurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Coeur::class);
    }

    //    /**
    //     * @return Coeur[] Returns an array of Coeur objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Coeur
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
    
    /** @return Coeur[] */
    public function findMatchs(Profil $moi): array
    {
        return $this->createQueryBuilder('c')
            ->innerJoin(Coeur::class, 'r', 'WITH','r.emetteur = c.destinataire AND r.destinataire = c.emetteur')
            ->andWhere('c.emetteur = :moi')
            ->setParameter('moi', $moi)
            ->orderBy('c.dateEnvoi', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /* Gère la récupération des profils les plus aimés.
     *
     * Exécute une requête via le QueryBuilder Doctrine qui récupère le pseudo et le
     * nombre de cœurs reçus (COUNT(c.id)) depuis la table Coeur, avec une jointure
     * interne (INNER JOIN) reliant chaque destinataire à son profil. Les résultats
     * sont regroupés par identifiant et pseudo, triés par nombre de cœurs reçus
     * dans l'ordre décroissant, puis limités au nombre demandé (3 par défaut).
     *
     * Retourne les résultats sous forme de tableau associatif.
     */
    public function lesPlusAimes(int $limite = 3): array
    {
        return $this->createQueryBuilder('c')
            ->select('d.pseudo AS pseudo, COUNT(c.id) AS nombre')
            ->join('c.destinataire', 'd')
            ->groupBy('d.id','d.pseudo')
            ->orderBy('nombre', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getArrayResult();
    }
}
