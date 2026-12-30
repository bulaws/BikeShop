<?php declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Makes article names unique. Fails without changes if duplicates exist: remove them and run it again.
 */
final class Version20261230130100 extends AbstractMigration
{
    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');
        // Databases created with doctrine:schema:create or schema:update already have the index.
        $this->skipIf($schema->hasTable('article') && $schema->getTable('article')->hasIndex('UNIQ_23A0E665E237E06'), 'The index already exists.');

        $this->addSql('ALTER TABLE article ADD UNIQUE INDEX UNIQ_23A0E665E237E06 (name)');
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE article DROP INDEX UNIQ_23A0E665E237E06');
    }
}
