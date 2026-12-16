<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260119155027 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Leer (Duplikat von Version20260119155019)';
    }

    public function up(Schema $schema): void
    {
        // Absichtlich leer: Die Tabelle "user" wird bereits in Version20260119155019 angelegt.
        // Die Datei bleibt bestehen, weil die Version in vorhandenen Datenbanken schon vermerkt ist.
    }

    public function down(Schema $schema): void
    {
        // Absichtlich leer: Die Tabelle "user" wird bereits in Version20260119155019 entfernt.
    }
}
