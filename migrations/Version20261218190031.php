<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261218190031 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE donation ADD accessory_name VARCHAR(100) DEFAULT NULL, ADD photo_filename VARCHAR(255) DEFAULT NULL, ADD item_condition VARCHAR(50) DEFAULT NULL, ADD food_category VARCHAR(80) DEFAULT NULL, ADD animal VARCHAR(50) DEFAULT NULL, ADD quantity VARCHAR(50) DEFAULT NULL, ADD unit VARCHAR(20) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE donation DROP accessory_name, DROP photo_filename, DROP item_condition, DROP food_category, DROP animal, DROP quantity, DROP unit');
    }
}
