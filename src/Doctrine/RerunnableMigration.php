<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\Migrations\AbstractMigration;

abstract class RerunnableMigration extends AbstractMigration
{
    public function isTransactional(): bool
    {
        return false;
    }

    /**
     * Adds one ALTER TABLE with a clause per entry, skipping entries the callback returns null for.
     *
     * @param array<string, mixed>                   $entries
     * @param callable(string, mixed): (string|null) $clause
     */
    protected function alterTable(string $table, array $entries, callable $clause): void
    {
        $clauses = array_filter(array_map($clause, array_keys($entries), $entries));
        if ($clauses !== []) {
            $this->addSql("ALTER TABLE $table " . implode(', ', $clauses));
        }
    }

    protected function hasColumn(string $table, string $column): bool
    {
        return $this->exists('columns', 'column_name', $table, $column);
    }

    protected function hasIndex(string $table, string $index): bool
    {
        return $this->exists('statistics', 'index_name', $table, $index);
    }

    protected function hasForeignKey(string $table, string $name): bool
    {
        return $this->exists('table_constraints', 'constraint_name', $table, $name, "AND constraint_type = 'FOREIGN KEY'");
    }

    private function exists(string $view, string $column, string $table, string $name, string $condition = ''): bool
    {
        return (bool) $this->connection->fetchOne(
            "SELECT COUNT(*) FROM information_schema.$view WHERE table_schema = DATABASE() AND table_name = ? AND $column = ? $condition",
            [$table, $name],
        );
    }
}
