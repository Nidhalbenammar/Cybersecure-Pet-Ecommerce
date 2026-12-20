<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216235228 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE adoption_animal (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, species VARCHAR(50) NOT NULL, breed VARCHAR(100) NOT NULL, age INT NOT NULL, gender VARCHAR(20) NOT NULL, description LONGTEXT DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, health_status VARCHAR(100) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE adoption_request (id INT AUTO_INCREMENT NOT NULL, full_name VARCHAR(150) NOT NULL, email VARCHAR(180) NOT NULL, phone VARCHAR(30) NOT NULL, address LONGTEXT NOT NULL, housing_type VARCHAR(50) NOT NULL, previous_pet_experience LONGTEXT DEFAULT NULL, motivation LONGTEXT DEFAULT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, animal_id INT NOT NULL, INDEX IDX_410896EE8E962C16 (animal_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE adoption_request ADD CONSTRAINT FK_410896EE8E962C16 FOREIGN KEY (animal_id) REFERENCES adoption_animal (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE adoption_request DROP FOREIGN KEY FK_410896EE8E962C16');
        $this->addSql('DROP TABLE adoption_animal');
        $this->addSql('DROP TABLE adoption_request');
    }
}
