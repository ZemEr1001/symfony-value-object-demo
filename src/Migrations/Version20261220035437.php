<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261220035437 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, order_number VARCHAR NOT NULL, placed_at DATETIME NOT NULL, promised_at DATETIME NOT NULL, total CLOB NOT NULL, customer_email VARCHAR NOT NULL, customer_emails CLOB NOT NULL, customer_phones CLOB NOT NULL, customer_comment VARCHAR DEFAULT NULL, delivery_type INTEGER NOT NULL, order_status VARCHAR(32) NOT NULL, delivery_attempts SMALLINT NOT NULL, delivery_city VARCHAR NOT NULL, delivery_street VARCHAR NOT NULL, delivery_geo CLOB NOT NULL, items CLOB NOT NULL, tags CLOB NOT NULL)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE orders');
    }
}
