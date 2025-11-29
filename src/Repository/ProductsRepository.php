<?php

namespace App\Repository;

use App\Entity\Products;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Query\Expr\Join;

/**
 * @extends ServiceEntityRepository<Products>
 */
class ProductsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Products::class);
    }

    /**
     * Find products paginated by category slug
     *
     * @param int $page
     * @param int $limit
     * @param string $slug
     * @return array
     */
    public function findProductsPaginated(int $page, int $limit, string $slug): array
    {
        $limit = abs($limit);
        $offset = ($page - 1) * $limit;

        $query = $this->createQueryBuilder('p')
            ->innerJoin('p.categories', 'c')
            ->where('c.slug = :slug')
            ->setParameter('slug', $slug)
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery();

        $paginator = new Paginator($query);
        $data = $paginator->getQuery()->getResult();

        return [
            'data' => $data,
            'pages' => ceil($paginator->count() / $limit),
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * Count products by category slug
     *
     * @param string $slug
     * @return int
     */
    public function countProductsByCategorySlug(string $slug): int
    {
        return $this->createQueryBuilder('p')
            ->select('count(p.id)')
            ->innerJoin('p.categories', 'c')
            ->where('c.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Find one product by slug with images
     *
     * @param string $slug
     * @return Products|null
     */
    public function findOneBySlugWithImages(string $slug): ?Products
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.images', 'i')  // Join the images relation
            ->addSelect('i')             // Select images
            ->andWhere('p.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }
    

    /**
     * Search products by name
     *
     * @param string $searchTerm
     * @return array
     */
    public function searchProductsByName(string $searchTerm)
    {
        $searchTerm = strtolower($searchTerm);

        return $this->createQueryBuilder('p')
            ->where('LOWER(p.name) LIKE :searchTerm')
            ->setParameter('searchTerm', '%' . $searchTerm . '%')
            ->leftJoin('p.categories', 'c', Join::WITH, 'c.slug = :slug')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get the product with the most stock
     *
     * @return Products|null
     */
    public function getProductWithMostStocks(): ?Products
    {
        return $this->createQueryBuilder('p')
            ->orderBy('p.stock', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Get the product with the least stock
     *
     * @return Products|null
     */
    public function getProductWithLeastStocks(): ?Products
    {
        return $this->createQueryBuilder('p')
            ->orderBy('p.stock', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Get the most ordered product based on order count
     *
     * @return Products|null
     */
    public function getMostOrderedProduct(): ?Products
    {
        return $this->createQueryBuilder('p')
            // Select the product and the count of orders related to it
            ->select('p', 'COUNT(od.id) AS orderCount')

            // Join with the OrdersDetails table to count the number of orders for each product
            ->leftJoin('p.ordersDetails', 'od')

            // Group the result by product to ensure we count orders per product
            ->groupBy('p.id')

            // Order by the count of orders in descending order to get the most ordered product
            ->orderBy('orderCount', 'DESC')

            // Limit to 1 result to get only the top-most ordered product
            ->setMaxResults(1)

            // Execute and return the result
            ->getQuery()
            ->getOneOrNullResult();
    }
}
