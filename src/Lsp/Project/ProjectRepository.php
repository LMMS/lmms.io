<?php

declare(strict_types=1);

namespace App\Lsp\Project;

use App\Lsp\Comment\Comment;
use App\Lsp\Rating\Rating;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
final class ProjectRepository extends ServiceEntityRepository
{
    public const PAGE_SIZE = 25;

    // Templates read these keys, so they keep the legacy column names
    private const ROW_SELECT = 'p.id, l.name AS license, p.size, u.realname, p.filename, u.login,
        c.name AS category, s.name AS subcategory,
        p.downloads, p.insertDate AS insert_date, p.updateDate AS update_date, p.description,
        (SELECT COUNT(cm.id) FROM ' . Comment::class . ' cm WHERE cm.project = p) AS comments,
        (SELECT COUNT(r1.id) FROM ' . Rating::class . ' r1 WHERE r1.project = p) AS rating_count,
        (SELECT COALESCE(AVG(r2.stars), 0) FROM ' . Rating::class . ' r2 WHERE r2.project = p) AS rating';

    public function __construct(
        ManagerRegistry $registry,
        private readonly ProjectMetadata $projectMetadata,
        private readonly ThumbnailGenerator $thumbnails,
    ) {
        parent::__construct($registry, Project::class);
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
                ->addSelect('p.downloads * p.downloads / (UNIX_TIMESTAMP(CURRENT_TIMESTAMP()) - UNIX_TIMESTAMP(p.insertDate)) AS HIDDEN popularity')
                ->orderBy('popularity', $order),
            'rating'    => $qb->orderBy('rating', $order)->addOrderBy('rating_count', $order),
            default     => $qb->orderBy('p.insertDate', $order),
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
        $row['thumb'] = $this->thumbnails->generate($id, $row['filename']);

        return $row;
    }

    public function listForWebResources(): array
    {
        return $this->getEntityManager()->createQuery(
            'SELECT p.filename AS fname, p.hash, c.name AS catname, s.name AS subcatname,
                p.size, p.updateDate AS date, u.login AS author
            FROM ' . Project::class . ' p
            JOIN p.category c
            JOIN p.subcategory s
            JOIN p.user u
            ORDER BY p.id',
        )->getArrayResult();
    }

    // Null also when its category, subcategory or license is gone
    public function findProject(int $id): ?Project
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

    public function findOneByHash(string $hash): ?Project
    {
        return $this->findOneBy(['hash' => $hash]);
    }

    // In SQL, so concurrent downloads don't lose increments
    public function incrementDownloads(Project $project): void
    {
        $this->getEntityManager()->createQuery(
            'UPDATE ' . Project::class . ' p SET p.downloads = p.downloads + 1 WHERE p.id = :id',
        )
            ->setParameter('id', $project->getId())
            ->execute();
    }

    private function getComments(int $fileId): array
    {
        return $this->getEntityManager()->createQuery(
            'SELECT u.realname, u.login, IDENTITY(cm.user) AS commentuser,
                IDENTITY(p.user) AS fileuser, cm.date, cm.text
            FROM ' . Comment::class . ' cm
            JOIN cm.user u
            JOIN cm.project p
            WHERE cm.project = :fileId
            ORDER BY cm.date',
        )
            ->setParameter('fileId', $fileId)
            ->getArrayResult();
    }

    private function getUserRating(int $fileId, int $userId): int
    {
        $rating = $this->getEntityManager()->getRepository(Rating::class)
            ->findOneBy(['project' => $fileId, 'user' => $userId]);

        return $rating?->getStars() ?? 0;
    }

    private function buildBaseQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->join('p.subcategory', 's')
            ->join('p.user', 'u')
            ->join('p.license', 'l');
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
            $qb->andWhere('LOWER(u.login) = LOWER(:login)')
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
                    'SELECT IDENTITY(sc.project) FROM ' . Comment::class . ' sc WHERE sc.text LIKE :search',
                ));
            }

            $qb->andWhere($condition)->setParameter('search', '%' . $search . '%');
        }
    }
}
