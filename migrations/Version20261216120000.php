<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tabelle person anlegen';
    }

    public function up(Schema $schema): void
    {
        // IF NOT EXISTS: In manchen Datenbanken wurde die Tabelle schon ohne Migration angelegt.
        $this->addSql('CREATE TABLE IF NOT EXISTS person (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, position VARCHAR(100) DEFAULT NULL, phone VARCHAR(100) DEFAULT NULL, email VARCHAR(180) DEFAULT NULL, image_id INTEGER DEFAULT NULL, sorting INTEGER DEFAULT 0 NOT NULL, published BOOLEAN NOT NULL, created_at DATETIME NOT NULL)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE person');
    }
}
