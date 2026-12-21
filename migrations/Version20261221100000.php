<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261221100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create product orders and order items.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE app_order (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, reference VARCHAR(30) NOT NULL, total NUMERIC(10, 3) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_23FA1E55AEA34913 (reference), INDEX IDX_23FA1E55A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE order_item (id INT AUTO_INCREMENT NOT NULL, order_id INT NOT NULL, product_id INT NOT NULL, product_name VARCHAR(180) NOT NULL, quantity INT NOT NULL, unit_price NUMERIC(10, 3) NOT NULL, INDEX IDX_52EA1F098D9F6D38 (order_id), INDEX IDX_52EA1F094584665A (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE app_order ADD CONSTRAINT FK_APP_ORDER_USER FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_ORDER_ITEM_ORDER FOREIGN KEY (order_id) REFERENCES app_order (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_ORDER_ITEM_PRODUCT FOREIGN KEY (product_id) REFERENCES product (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_ORDER_ITEM_ORDER');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_ORDER_ITEM_PRODUCT');
        $this->addSql('ALTER TABLE app_order DROP FOREIGN KEY FK_APP_ORDER_USER');
        $this->addSql('DROP TABLE order_item');
        $this->addSql('DROP TABLE app_order');
    }
}
