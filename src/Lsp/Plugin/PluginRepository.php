<?php

declare(strict_types=1);

namespace App\Lsp\Plugin;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Plugin>
 */
final class PluginRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Plugin::class);
    }

    /**
     * @param list<string> $names
     *
     * @return list<Plugin>
     */
    public function resolve(array $names, PluginKind $kind): array
    {
        if ($names === []) {
            return [];
        }

        $known = [];
        foreach ($this->findBy(['name' => $names]) as $plugin) {
            $known[$plugin->getName()] = $plugin;
        }

        return array_map(function (string $name) use ($known, $kind) {
            if (isset($known[$name])) {
                return $known[$name];
            }

            $plugin = new Plugin($name, $kind);
            $this->getEntityManager()->persist($plugin);

            return $plugin;
        }, $names);
    }
}
