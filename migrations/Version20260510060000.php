<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260510060000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add content uniqueness and search ordering indexes.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE UNIQUE INDEX uniq_content_provider_external_id ON content (provider, external_id)');
        $this->addSql('CREATE INDEX idx_content_score ON content (score)');
        $this->addSql('CREATE INDEX idx_content_type_score ON content (type, score)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_content_type_score ON content');
        $this->addSql('DROP INDEX idx_content_score ON content');
        $this->addSql('DROP INDEX uniq_content_provider_external_id ON content');
    }
}
