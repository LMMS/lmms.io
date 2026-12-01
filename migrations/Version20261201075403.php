<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201075403 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add web previews for LSP files';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE previews (id INT AUTO_INCREMENT NOT NULL, location VARCHAR(255) NOT NULL, file_id INT NOT NULL, kind VARCHAR(10) NOT NULL, width INT DEFAULT NULL, height INT DEFAULT NULL, UNIQUE INDEX UNIQ_3D6E7A8893CB796C3BC4BCD9 (file_id, kind), INDEX IDX_3D6E7A8893CB796C (file_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE previews ADD CONSTRAINT FK_3D6E7A8893CB796C FOREIGN KEY (file_id) REFERENCES files (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE previews DROP FOREIGN KEY FK_3D6E7A8893CB796C');
        $this->addSql('DROP TABLE previews');
    }
}
