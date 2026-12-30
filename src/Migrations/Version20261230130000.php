<?php declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Makes usernames and emails unique. Fails without changes if duplicates exist: remove them and run it again.
 */
final class Version20261230130000 extends AbstractMigration
{
    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');
        // Databases created with doctrine:schema:create or schema:update already have the index.
        $this->skipIf($schema->hasTable('user') && $schema->getTable('user')->hasIndex('UNIQ_8D93D64924A232CF'), 'The index already exists.');

        $this->addSql('ALTER TABLE user ADD UNIQUE INDEX UNIQ_8D93D64924A232CF (user_name), ADD UNIQUE INDEX UNIQ_8D93D649E7927C74 (email)');
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE user DROP INDEX UNIQ_8D93D64924A232CF, DROP INDEX UNIQ_8D93D649E7927C74');
    }
}
