<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Lsp\Comment\Comment;
use App\Lsp\Preview\Image\ImagePreview;
use App\Lsp\Project\ProjectAnalysis;
use App\Lsp\Project\ProjectAnalyzer;
use App\Lsp\Rating\Rating;
use App\Security\User;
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

    private const SUMMARY_SELECT = 'p.id, p.filename, p.description, c.name AS category, s.name AS subcategory,
        l.name AS license, p.size, p.downloads, p.createdAt, p.updatedAt,
        u.login AS authorLogin, u.realname AS authorName,
        (SELECT COUNT(cm.id) FROM ' . Comment::class . ' cm WHERE cm.file = p AND cm.user IS NOT NULL) AS commentCount,
        (SELECT COALESCE(AVG(r2.stars), 0) FROM ' . Rating::class . ' r2 WHERE r2.file = p) AS rating,
        (SELECT COUNT(r1.id) FROM ' . Rating::class . ' r1 WHERE r1.file = p) AS ratingCount,
        ip.location AS previewLocation, ip.width AS previewWidth, ip.height AS previewHeight';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, File::class);
    }

    public function search(FileSearch $search, string $category = '', string $subcategory = '', ?User $author = null): FilePage
    {
        $qb = $this->buildBaseQuery();
        $this->applyFilters($qb, $category, $subcategory, $search->text, $author, $search->inComments);

        $total = (int) (clone $qb)
            ->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $qb->select(self::SUMMARY_SELECT);

        match ($search->sort) {
            'downloads' => $qb
                ->addSelect('p.downloads * p.downloads / (UNIX_TIMESTAMP(CURRENT_TIMESTAMP()) - UNIX_TIMESTAMP(p.createdAt)) AS HIDDEN popularity')
                ->orderBy('popularity', $search->order),
            'rating'    => $qb->orderBy('rating', $search->order)->addOrderBy('ratingCount', $search->order),
            default     => $qb->orderBy('p.createdAt', $search->order),
        };

        $rows = $qb
            ->setFirstResult($search->page * self::PAGE_SIZE)
            ->setMaxResults(self::PAGE_SIZE)
            ->getQuery()
            ->getArrayResult();

        return new FilePage(array_map($this->summary(...), $rows), $total, $search->page, self::PAGE_SIZE);
    }

    public function findSummary(int $id): ?FileSummary
    {
        $row = $this->buildBaseQuery()
            ->select(self::SUMMARY_SELECT)
            ->where('p.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult(AbstractQuery::HYDRATE_ARRAY);

        return $row !== null ? $this->summary($row) : null;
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

    /**
     * @return list<File>
     */
    public function findWithStaleProjectAnalysis(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin(ProjectAnalysis::class, 'pa', Join::WITH, 'pa.file = p')
            ->where('pa.id IS NULL OR pa.analyzerVersion < :version')
            ->setParameter('version', ProjectAnalyzer::VERSION)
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

    private function summary(array $row): FileSummary
    {
        return new FileSummary(...[
            ...$row,
            'commentCount' => (int) $row['commentCount'],
            'rating'       => (float) $row['rating'],
            'ratingCount'  => (int) $row['ratingCount'],
        ]);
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
        ?User $author,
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

        if ($author !== null) {
            $qb->andWhere('p.user = :author')
               ->setParameter('author', $author);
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
