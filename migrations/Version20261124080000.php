<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261124080000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Baseline: the legacy schema and its lookup data';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->addSql('CREATE TABLE IF NOT EXISTS `comments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `file_id` int(11) NOT NULL DEFAULT 0,
  `date` timestamp NOT NULL DEFAULT current_timestamp(),
  `text` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`,`file_id`),
  KEY `comments_file_id` (`file_id`),
  KEY `comments_user_id` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->addSql('CREATE TABLE IF NOT EXISTS `files` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `filename` varchar(255) DEFAULT NULL,
  `license_id` int(10) unsigned NOT NULL DEFAULT 0,
  `category` int(10) unsigned NOT NULL DEFAULT 0,
  `subcategory` int(11) NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `insert_date` timestamp NULL DEFAULT current_timestamp(),
  `update_date` timestamp NULL DEFAULT NULL,
  `rate` int(10) unsigned DEFAULT NULL,
  `size` int(11) NOT NULL DEFAULT 0,
  `hash` varchar(40) DEFAULT NULL,
  `downloads` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `Files_FKIndex1` (`category`),
  KEY `Files_FKIndex3` (`license_id`),
  KEY `subcategory` (`subcategory`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->addSql('CREATE TABLE IF NOT EXISTS `filetypes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `extension` varchar(20) NOT NULL DEFAULT \'\',
  `category` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->addSql('CREATE TABLE IF NOT EXISTS `licenses` (
  `id` int(10) unsigned zerofill NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->addSql('CREATE TABLE IF NOT EXISTS `ratings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `file_id` int(11) NOT NULL DEFAULT 0,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `stars` smallint(6) NOT NULL DEFAULT 3,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `file_id` (`file_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->addSql('CREATE TABLE IF NOT EXISTS `subcategories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category` int(11) NOT NULL DEFAULT 0,
  `name` varchar(255) NOT NULL DEFAULT \'\',
  PRIMARY KEY (`id`),
  KEY `category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->addSql('CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `login` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL DEFAULT \'\',
  `realname` varchar(255) DEFAULT NULL,
  `is_admin` tinyint(1) DEFAULT NULL,
  `loginFailureCount` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->addSql('INSERT IGNORE INTO `filetypes` VALUES (2,\'.xpf\',3),(3,\'.wav\',2),(4,\'.ogg\',2),(5,\'.mmp\',1),(6,\'.mmpz\',1),(7,\'.mmpz\',4),(8,\'.mmp\',4),(9,\'.png\',5),(10,\'.jpg\',5),(11,\'.tar.gz\',6),(12,\'.tar.bz2\',6)');
        $this->addSql('INSERT IGNORE INTO `categories` VALUES (1,\'Projects\'),(2,\'Samples\'),(3,\'Presets\'),(4,\'Tutorials\'),(5,\'Screenshots\'),(6,\'UI themes\')');
        $this->addSql('INSERT IGNORE INTO `subcategories` VALUES (1,1,\'Classical\'),(2,1,\'Covers\'),(3,1,\'HipHop\'),(4,1,\'Metal\'),(5,1,\'Misc\'),(6,1,\'Pop\'),(7,1,\'Trance\'),(8,1,\'Drum\\\'n\\\'Bass\'),(9,2,\'Basses\'),(10,2,\'Drums\'),(11,2,\'Misc\'),(12,2,\'Strings\'),(13,3,\'Basses\'),(14,3,\'Drums\'),(15,3,\'Misc\'),(16,3,\'Strings\'),(17,2,\'Synths\'),(18,2,\'Guitars\'),(19,2,\'Effects\'),(20,2,\'Wind instruments\'),(21,2,\'Pianos\'),(22,2,\'Bassloops\'),(23,2,\'Beats\'),(24,4,\'Misc\'),(25,4,\'Getting started\'),(26,4,\'Advanced\'),(27,1,\'Industrial\'),(28,1,\'Hardcore\'),(29,1,\'Rock\'),(30,1,\'Blues/Jazz\'),(31,1,\'House\'),(32,1,\'Eurodance\'),(33,1,\'Reggae\'),(34,1,\'Chiptune\'),(35,2,\'Choir/Voice\'),(36,2,\'Pads\'),(37,2,\'Claps\'),(38,2,\'Hats\'),(39,2,\'Snares\'),(40,2,\'Kicks\'),(41,2,\'Toms\'),(42,2,\'Cymbals\'),(43,1,\'Ambient\'),(44,3,\'Pads\'),(45,3,\'Choir/Voice\'),(46,3,\'Effects\'),(47,3,\'Synth\'),(48,3,\'Piano\'),(49,3,\'Arpeggios\'),(50,3,\'Plucked\'),(51,3,\'Fantasy\'),(52,3,\'Reed/Wind\'),(53,3,\'Brass\'),(54,1,\'Funk\'),(55,5,\'LMMS 0.4.x\'),(56,5,\'Documentation\'),(57,5,\'Misc\'),(58,6,\'Misc\'),(59,6,\'Modern\'),(60,6,\'Dark\'),(61,6,\'Light\'),(62,5,\'Themes\')');
        $this->addSql('INSERT IGNORE INTO `licenses` VALUES (0000000001,\'Artistic License 2.0\',NULL),(0000000002,\'BSD\',NULL),(0000000003,\'Common Public License\',NULL),(0000000004,\'GNU Free Documentation License\',NULL),(0000000005,\'Green openmusic\',NULL),(0000000006,\'Yellow openmusic\',NULL),(0000000007,\'Red openmusic\',NULL),(0000000008,\'Creative Commons (by)\',NULL),(0000000009,\'Creative Commons (by-nc)\',NULL),(0000000010,\'Creative Commons (by-nd)\',NULL),(0000000011,\'Creative Commons (by-sa)\',NULL),(0000000013,\'Creative Commons (by-nc-sa)\',NULL),(0000000012,\'Creative Commons (by-nc-nd)\',NULL),(0000000014,\'No Rights Reserved (CC0)\',NULL)');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('The baseline holds user data; drop the tables by hand if you really mean to.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
