<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Lsp\Comment\Comment;
use App\Lsp\Preview\Image\ImagePreview;
use App\Lsp\Rating\Rating;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<File>
 */
final class FileRepository extends ServiceEntityRepository
{
    public const PAGE_SIZE = 25;

    // Templates read these keys, so they keep the legacy column names
    private const ROW_SELECT = 'p.id, l.name AS license, p.size, u.realname, p.filename, u.login,
        c.name AS category, s.name AS subcategory,
        p.downloads, p.createdAt AS insert_date, p.updatedAt AS update_date, p.description,
        ip.location AS preview_location, ip.width AS preview_width, ip.height AS preview_height,
        (SELECT COUNT(cm.id) FROM ' . Comment::class . ' cm WHERE cm.file = p AND cm.user IS NOT NULL) AS comments,
        (SELECT COUNT(r1.id) FROM ' . Rating::class . ' r1 WHERE r1.file = p) AS rating_count,
        (SELECT COALESCE(AVG(r2.stars), 0) FROM ' . Rating::class . ' r2 WHERE r2.file = p) AS rating';

    public function __construct(
        ManagerRegistry $registry,
        private readonly ProjectMetadata $projectMetadata,
    ) {
        parent::__construct($registry, File::class);
    }

    public function search(
        string $category = '',
        string $subcategory = '',
        string $search = '',
        string $userName = '',
        string $sort = 'date',
        string $order = 'DESC',
        int $page = 0,
        bool $commentSearch = false,
    ): array {
        $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

        $qb = $this->buildBaseQuery();
        $this->applyFilters($qb, $category, $subcategory, $search, $userName, $commentSearch);

        $count = (int) (clone $qb)
            ->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $qb->select(self::ROW_SELECT);

        match ($sort) {
            'downloads' => $qb
                ->addSelect('p.downloads * p.downloads / (UNIX_TIMESTAMP(CURRENT_TIMESTAMP()) - UNIX_TIMESTAMP(p.createdAt)) AS HIDDEN popularity')
                ->orderBy('popularity', $order),
            'rating'    => $qb->orderBy('rating', $order)->addOrderBy('rating_count', $order),
            default     => $qb->orderBy('p.createdAt', $order),
        };

        $rows = $qb
            ->setFirstResult($page * self::PAGE_SIZE)
            ->setMaxResults(self::PAGE_SIZE)
            ->getQuery()
            ->getArrayResult();

        return [$count, $rows];
    }

    public function findById(int $id, ?int $userId = null): ?array
    {
        $row = $this->buildBaseQuery()
            ->select(self::ROW_SELECT)
            ->where('p.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult(AbstractQuery::HYDRATE_ARRAY);

        if ($row === null) {
            return null;
        }

        $row['comment_section'] = $this->getComments($id);
        $row['session_rating'] = $userId !== null ? $this->getUserRating($id, $userId) : 0;
        $row['lmms_version'] = $this->projectMetadata->creatorVersion($id, $row['filename']);

        return $row;
    }

    public function listForWebResources(): array
    {
        return $this->getEntityManager()->createQuery(
            'SELECT p.filename AS fname, p.hash, c.name AS catname, s.name AS subcatname,
                p.size, p.updatedAt AS date, u.login AS author
            FROM ' . File::class . ' p
            JOIN p.category c
            JOIN p.subcategory s
            JOIN p.user u
            ORDER BY p.id',
        )->getArrayResult();
    }

    // Null also when its category, subcategory or license is gone
    public function findFile(int $id): ?File
    {
        return $this->createQueryBuilder('p')
            ->addSelect('c', 's', 'l')
            ->join('p.category', 'c')
            ->join('p.subcategory', 's')
            ->join('p.license', 'l')
            ->where('p.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return list<File>
     */
    public function findWithoutImagePreview(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin(ImagePreview::class, 'ip', Join::WITH, 'ip.file = p')
            ->where('ip.id IS NULL')
            ->orderBy('p.id')
            ->getQuery()
            ->getResult();
    }

    public function findOneByHash(string $hash): ?File
    {
        return $this->findOneBy(['hash' => $hash]);
    }

    // In SQL, so concurrent downloads don't lose increments
    public function incrementDownloads(File $file): void
    {
        $this->getEntityManager()->createQuery(
            'UPDATE ' . File::class . ' p SET p.downloads = p.downloads + 1 WHERE p.id = :id',
        )
            ->setParameter('id', $file->getId())
            ->execute();
    }

    private function getComments(int $fileId): array
    {
        return $this->getEntityManager()->createQuery(
            'SELECT u.realname, u.login, IDENTITY(cm.user) AS commentuser,
                IDENTITY(p.user) AS fileuser, cm.createdAt AS date, cm.text
            FROM ' . Comment::class . ' cm
            JOIN cm.user u
            JOIN cm.file p
            WHERE cm.file = :fileId
            ORDER BY cm.createdAt',
        )
            ->setParameter('fileId', $fileId)
            ->getArrayResult();
    }

    private function getUserRating(int $fileId, int $userId): int
    {
        $rating = $this->getEntityManager()->getRepository(Rating::class)
            ->findOneBy(['file' => $fileId, 'user' => $userId]);

        return $rating?->getStars() ?? 0;
    }

    private function buildBaseQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->join('p.subcategory', 's')
            ->join('p.user', 'u')
            ->join('p.license', 'l')
            ->leftJoin(ImagePreview::class, 'ip', Join::WITH, 'ip.file = p');
    }

    private function applyFilters(
        QueryBuilder $qb,
        string $category,
        string $subcategory,
        string $search,
        string $userName,
        bool $commentSearch,
    ): void {
        if ($category !== '') {
            $qb->andWhere('c.name = :category')
               ->setParameter('category', $category);
        }

        if ($subcategory !== '') {
            $qb->andWhere('s.name = :subcategory')
               ->setParameter('subcategory', html_entity_decode($subcategory));
        }

        if ($userName !== '') {
            $qb->andWhere('u.login = :login')
               ->setParameter('login', $userName);
        }

        if ($search !== '') {
            $condition = $qb->expr()->orX(
                'p.filename LIKE :search',
                'u.login LIKE :search',
                'u.realname LIKE :search',
            );

            if ($commentSearch) {
                $condition->add($qb->expr()->in(
                    'p.id',
                    'SELECT IDENTITY(sc.file) FROM ' . Comment::class . ' sc WHERE sc.text LIKE :search AND sc.user IS NOT NULL',
                ));
            }

            $qb->andWhere($condition)->setParameter('search', '%' . $search . '%');
        }
    }
}
