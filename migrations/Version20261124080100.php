<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Doctrine\RerunnableMigration;
use Doctrine\DBAL\Schema\Schema;

final class Version20261124080100 extends RerunnableMigration
{
    private const RENAMED_INDEXES = [
        'comments'      => ['comments_file_id' => 'IDX_5F9E962A93CB796C', 'comments_user_id' => 'IDX_5F9E962AA76ED395'],
        'files'         => ['Files_FKIndex1' => 'IDX_635405964C19C1', 'subcategory' => 'IDX_6354059DDCA448', 'user_id' => 'IDX_6354059A76ED395', 'Files_FKIndex3' => 'IDX_6354059460F904B'],
        'filetypes'     => ['category' => 'IDX_8DE9914564C19C1'],
        'ratings'       => ['file_id' => 'IDX_CEB607C993CB796C', 'user_id' => 'IDX_CEB607C9A76ED395'],
        'subcategories' => ['category' => 'IDX_6562A1CB64C19C1'],
    ];

    private const NEW_INDEXES = [
        'files'   => [
            'insert_date'                        => 'INDEX insert_date (insert_date)',
            'category__insert_date'              => 'INDEX category__insert_date (category, insert_date)',
            'category__subcategory__insert_date' => 'INDEX category__subcategory__insert_date (category, subcategory, insert_date)',
            'hash'                               => 'INDEX hash (hash)',
        ],
        'ratings' => ['UNIQ_CEB607C993CB796CA76ED395' => 'UNIQUE INDEX UNIQ_CEB607C993CB796CA76ED395 (file_id, user_id)'],
        'users'   => ['UNIQ_1483A5E9AA08CB10' => 'UNIQUE INDEX UNIQ_1483A5E9AA08CB10 (login)'],
    ];

    private const FOREIGN_KEYS = [
        'subcategories' => ['FK_6562A1CB64C19C1' => 'FOREIGN KEY (category) REFERENCES categories (id)'],
        'filetypes'     => ['FK_8DE9914564C19C1' => 'FOREIGN KEY (category) REFERENCES categories (id)'],
        'files'         => [
            'FK_635405964C19C1'  => 'FOREIGN KEY (category) REFERENCES categories (id)',
            'FK_6354059DDCA448'  => 'FOREIGN KEY (subcategory) REFERENCES subcategories (id)',
            'FK_6354059A76ED395' => 'FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL',
            'FK_6354059460F904B' => 'FOREIGN KEY (license_id) REFERENCES licenses (id)',
        ],
        'comments'      => [
            'FK_5F9E962A93CB796C' => 'FOREIGN KEY (file_id) REFERENCES files (id) ON DELETE CASCADE',
            'FK_5F9E962AA76ED395' => 'FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL',
        ],
        'ratings'       => [
            'FK_CEB607C993CB796C' => 'FOREIGN KEY (file_id) REFERENCES files (id) ON DELETE CASCADE',
            'FK_CEB607C9A76ED395' => 'FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL',
        ],
    ];

    // Grouped rather than self-joined: login has no index yet, so a self-join compares every pair
    private const DUPLICATE_USERS = 'FROM users u
        JOIN (SELECT login, MIN(id) AS kept_id FROM users GROUP BY login HAVING COUNT(*) > 1) d ON d.login = u.login AND u.id > d.kept_id';

    private const USER_HAS_ACTIVITY = '(EXISTS (SELECT 1 FROM files WHERE user_id = u.id)
        OR EXISTS (SELECT 1 FROM comments WHERE user_id = u.id)
        OR EXISTS (SELECT 1 FROM ratings WHERE user_id = u.id))';

    public function getDescription(): string
    {
        return 'Align the legacy schema with the entity mapping and add foreign keys';
    }

    public function up(Schema $schema): void
    {
        // MySQL 8.0 can return wrong results when planning with stale statistics
        $this->connection->fetchAllAssociative('ANALYZE TABLE users, files, comments, ratings, categories, subcategories, filetypes, licenses');

        $this->abortIf((int) $this->connection->fetchOne(
            'SELECT (SELECT COUNT(*) FROM subcategories s LEFT JOIN categories c ON c.id = s.category WHERE c.id IS NULL)
                  + (SELECT COUNT(*) FROM filetypes t LEFT JOIN categories c ON c.id = t.category WHERE c.id IS NULL)
                  + (SELECT COUNT(*) FROM categories WHERE name IS NULL)
                  + (SELECT COUNT(*) FROM licenses WHERE name IS NULL)',
        ) > 0, 'Some subcategories or filetypes reference a category that does not exist, or a category or license has no name.');

        $this->abortIf(
            (bool) $this->connection->fetchOne('SELECT COUNT(*) ' . self::DUPLICATE_USERS . ' WHERE ' . self::USER_HAS_ACTIVITY),
            'Some accounts share a login and have uploads, comments or ratings; merge them by hand.',
        );

        // MyISAM can't hold foreign keys
        $this->addSql('ALTER TABLE comments ENGINE=InnoDB');
        if ($this->hasColumn('users', 'pw')) {
            $this->addSql('ALTER TABLE users DROP COLUMN pw');
        }

        // Rows on deleted files would block the foreign keys, so archive them
        foreach (['comments', 'ratings'] as $table) {
            $this->addSql("CREATE TABLE IF NOT EXISTS {$table}_orphaned LIKE $table");
            $this->addSql("INSERT IGNORE INTO {$table}_orphaned SELECT t.* FROM $table t LEFT JOIN files f ON f.id = t.file_id WHERE f.id IS NULL");
            $this->addSql("DELETE t FROM $table t LEFT JOIN files f ON f.id = t.file_id WHERE f.id IS NULL");
        }

        $this->addSql("UPDATE users SET login = '' WHERE login IS NULL");
        $this->addSql('UPDATE users SET is_admin = 0 WHERE is_admin IS NULL');
        $this->addSql("UPDATE files SET filename = '' WHERE filename IS NULL");
        $this->addSql("UPDATE files SET hash = '' WHERE hash IS NULL");
        $this->addSql("UPDATE comments SET text = '' WHERE text IS NULL");

        $this->addSql('ALTER TABLE categories CHANGE id id INT AUTO_INCREMENT NOT NULL, CHANGE name name VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE licenses CHANGE id id INT AUTO_INCREMENT NOT NULL, CHANGE name name VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE subcategories CHANGE id id INT AUTO_INCREMENT NOT NULL, CHANGE category category INT NOT NULL, CHANGE name name VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE filetypes CHANGE extension extension VARCHAR(20) NOT NULL, CHANGE category category INT NOT NULL');
        $this->addSql('ALTER TABLE users CHANGE login login VARCHAR(20) NOT NULL, CHANGE password password VARCHAR(255) NOT NULL, CHANGE is_admin is_admin TINYINT DEFAULT 0 NOT NULL');
        if ($this->hasColumn('users', 'loginFailureCount')) {
            $this->addSql('ALTER TABLE users DROP loginFailureCount');
        }
        if (!$this->hasColumn('users', 'created_at')) {
            $this->addSql('ALTER TABLE users ADD created_at DATETIME DEFAULT NULL');
        }
        if ($this->hasColumn('files', 'rate')) {
            $this->addSql('ALTER TABLE files DROP rate');
        }
        $this->addSql('ALTER TABLE files CHANGE id id INT AUTO_INCREMENT NOT NULL, CHANGE user_id user_id INT DEFAULT NULL, CHANGE filename filename VARCHAR(255) NOT NULL, CHANGE license_id license_id INT DEFAULT NULL, CHANGE category category INT DEFAULT NULL, CHANGE subcategory subcategory INT DEFAULT NULL, CHANGE size size INT NOT NULL, CHANGE hash hash VARCHAR(40) NOT NULL, CHANGE insert_date insert_date DATETIME DEFAULT CURRENT_TIMESTAMP, CHANGE update_date update_date DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE comments CHANGE id id INT AUTO_INCREMENT NOT NULL, CHANGE user_id user_id INT DEFAULT NULL, CHANGE file_id file_id INT NOT NULL, CHANGE text text TEXT NOT NULL, CHANGE date date DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL');
        $this->addSql('ALTER TABLE ratings CHANGE id id INT AUTO_INCREMENT NOT NULL, CHANGE file_id file_id INT NOT NULL, CHANGE user_id user_id INT DEFAULT NULL, CHANGE stars stars SMALLINT NOT NULL');

        // Estimated: ids grow over time, so an account registered no later than the first upload or comment of any account at or above its id
        $this->addSql('UPDATE users u JOIN (
            SELECT id, MIN(seen) OVER (ORDER BY id DESC ROWS UNBOUNDED PRECEDING) AS estimate FROM (
                SELECT users.id, LEAST(COALESCE(f.at, c.at), COALESCE(c.at, f.at)) AS seen FROM users
                LEFT JOIN (SELECT user_id, MIN(insert_date) AS at FROM files GROUP BY user_id) f ON f.user_id = users.id
                LEFT JOIN (SELECT user_id, MIN(date) AS at FROM (SELECT user_id, date FROM comments UNION ALL SELECT user_id, date FROM comments_orphaned) a GROUP BY user_id) c ON c.user_id = users.id
            ) s
        ) e ON e.id = u.id
        SET u.created_at = e.estimate WHERE u.created_at IS NULL');

        // The category column duplicates the subcategory's, which wins where they disagree
        $this->addSql('UPDATE files f JOIN subcategories s ON s.id = f.subcategory SET f.category = s.category WHERE f.category <> s.category');
        foreach (['user_id' => 'users', 'category' => 'categories', 'subcategory' => 'subcategories', 'license_id' => 'licenses'] as $column => $parent) {
            $this->addSql("UPDATE files t LEFT JOIN $parent p ON p.id = t.$column SET t.$column = NULL WHERE p.id IS NULL");
        }
        foreach (['comments', 'ratings'] as $table) {
            $this->addSql("UPDATE $table t LEFT JOIN users u ON u.id = t.user_id SET t.user_id = NULL WHERE u.id IS NULL");
        }

        $this->addSql('DELETE u ' . self::DUPLICATE_USERS . ' WHERE NOT ' . self::USER_HAS_ACTIVITY);
        $this->addSql('DELETE r FROM ratings r
            JOIN (SELECT file_id, user_id, MAX(id) AS kept_id FROM ratings GROUP BY file_id, user_id HAVING COUNT(*) > 1) d
              ON d.file_id = r.file_id AND d.user_id = r.user_id AND r.id < d.kept_id');

        if ($this->hasIndex('comments', 'user_id')) {
            $this->addSql('DROP INDEX user_id ON comments');
        }
        foreach (self::RENAMED_INDEXES as $table => $indexes) {
            $this->alterTable($table, $indexes, fn (string $old, string $new): ?string => $this->hasIndex($table, $old) ? "RENAME INDEX $old TO $new" : null);
        }
        foreach (self::NEW_INDEXES as $table => $indexes) {
            $this->alterTable($table, $indexes, fn (string $name, string $index): ?string => $this->hasIndex($table, $name) ? null : "ADD $index");
        }
        foreach (self::FOREIGN_KEYS as $table => $keys) {
            $this->alterTable($table, $keys, fn (string $name, string $key): ?string => $this->hasForeignKey($table, $name) ? null : "ADD CONSTRAINT $name $key");
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('This can\'t be undone; restore the backup taken before deploying.');
    }
}
