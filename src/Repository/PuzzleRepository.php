<?php

namespace App\Repository;

use App\Entity\Puzzle;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Puzzle>
 */
class PuzzleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Puzzle::class);
    }

    public function findTutorial(): ?Puzzle
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->where('c.slug = :slug')
            ->andWhere('p.isPublished = true')
            ->setParameter('slug', 'tutorial')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Get all puzzles with User gameSessions linked
     */
    public function findAllButTutorialWithUserSessions(?User $user): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.category', 'c')
            ->where('p.isPublished = true')
            ->andWhere('c.slug != :slug')
            ->setParameter('slug', 'tutorial')
            ->addSelect('c');

        if ($user) {
            // Join only user's game sessions
            $qb->leftJoin('p.gameSessions', 'gs', 'WITH', 'gs.user = :user')
                ->addSelect('gs')
                ->setParameter('user', $user);
        }

        return $qb->getQuery()->getResult();
    }

    //    /**
    //     * @return Puzzle[] Returns an array of Puzzle objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Puzzle
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
