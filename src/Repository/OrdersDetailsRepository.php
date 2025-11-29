<?php 
namespace App\Repository;

use App\Entity\Products;
use App\Entity\OrdersDetails;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OrdersDetails>
 */
class OrdersDetailsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrdersDetails::class);
    }

    /**
     * Get the most ordered product
     *
     * @return Products|null
     */
    public function getMostOrderedProduct()
    {
        return $this->createQueryBuilder('od')
            ->select('p.id, p.name, SUM(od.quantity) as total_quantity')
            ->leftJoin('od.products', 'p')
            ->groupBy('p.id')
            ->orderBy('total_quantity', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function getLeastOrderedProduct()
    {
        return $this->createQueryBuilder('od')
            ->select('p.id, p.name, SUM(od.quantity) as total_quantity')
            ->leftJoin('od.products', 'p')
            ->groupBy('p.id')
            ->orderBy('total_quantity', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
