<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Doctrine\RerunnableMigration;
use Doctrine\DBAL\Schema\Schema;

final class Version20261124080200 extends RerunnableMigration
{
    private const COLUMNS = [
        'files'         => ['category' => 'category_id', 'subcategory' => 'subcategory_id', 'insert_date' => 'created_at', 'update_date' => 'updated_at'],
        'subcategories' => ['category' => 'category_id'],
        'filetypes'     => ['category' => 'category_id'],
        'comments'      => ['date' => 'created_at'],
    ];

    private const INDEXES = [
        'files'         => [
            'IDX_635405964C19C1'                 => 'IDX_635405912469DE2',
            'IDX_6354059DDCA448'                 => 'IDX_63540595DC6FE57',
            'insert_date'                        => 'IDX_63540598B8E8428',
            'category__insert_date'              => 'IDX_635405912469DE28B8E8428',
            'category__subcategory__insert_date' => 'IDX_635405912469DE25DC6FE578B8E8428',
            'hash'                               => 'IDX_6354059D1B862B8',
        ],
        'subcategories' => ['IDX_6562A1CB64C19C1' => 'IDX_6562A1CB12469DE2'],
        'filetypes'     => ['IDX_8DE9914564C19C1' => 'IDX_8DE9914512469DE2'],
    ];

    // Named after their column, so they are dropped and added again under the new name
    private const OLD_FOREIGN_KEYS = [
        'files'         => ['FK_635405964C19C1', 'FK_6354059DDCA448'],
        'subcategories' => ['FK_6562A1CB64C19C1'],
        'filetypes'     => ['FK_8DE9914564C19C1'],
    ];

    private const FOREIGN_KEYS = [
        'files'         => [
            'FK_635405912469DE2' => 'FOREIGN KEY (category_id) REFERENCES categories (id)',
            'FK_63540595DC6FE57' => 'FOREIGN KEY (subcategory_id) REFERENCES subcategories (id)',
        ],
        'subcategories' => ['FK_6562A1CB12469DE2' => 'FOREIGN KEY (category_id) REFERENCES categories (id)'],
        'filetypes'     => ['FK_8DE9914512469DE2' => 'FOREIGN KEY (category_id) REFERENCES categories (id)'],
    ];

    public function getDescription(): string
    {
        return 'Rename the legacy columns to what Doctrine would call them';
    }

    public function up(Schema $schema): void
    {
        foreach (self::OLD_FOREIGN_KEYS as $table => $keys) {
            $this->alterTable($table, array_flip($keys), fn (string $name): ?string => $this->hasForeignKey($table, $name) ? "DROP FOREIGN KEY $name" : null);
        }
        foreach (self::COLUMNS as $table => $columns) {
            $this->alterTable($table, $columns, fn (string $old, string $new): ?string => $this->hasColumn($table, $old) ? "RENAME COLUMN $old TO $new" : null);
        }
        foreach (self::INDEXES as $table => $indexes) {
            $this->alterTable($table, $indexes, fn (string $old, string $new): ?string => $this->hasIndex($table, $old) ? "RENAME INDEX $old TO $new" : null);
        }
        foreach (self::FOREIGN_KEYS as $table => $keys) {
            $this->alterTable($table, $keys, fn (string $name, string $key): ?string => $this->hasForeignKey($table, $name) ? null : "ADD CONSTRAINT $name $key");
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Version20261124080100 can\'t be undone; restore the backup taken before deploying.');
    }
}
