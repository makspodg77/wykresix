<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add CHECK constraints for enum columns, delete reset password requests with their user';
    }

    /**
     * SQLite ignores "PRAGMA foreign_keys" inside a transaction, so rebuildTables() starts its own.
     */
    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->rebuildTables(
            roleCheck: " CHECK (role IN ('TEACHER', 'STUDENT'))",
            typeCheck: " CHECK (type IN ('BAR', 'LINE', 'PIE', 'HISTOGRAM'))",
            ratingCheck: " CHECK (rating IN ('SAD', 'NEUTRAL', 'HAPPY'))",
            resetRequestOnDelete: ' ON DELETE CASCADE',
        );
    }

    public function down(Schema $schema): void
    {
        $this->rebuildTables();
    }

    /**
     * SQLite cannot add a constraint to an existing table: https://www.sqlite.org/lang_altertable.html#otheralter
     * With foreign keys enabled, DROP TABLE would also delete the rows that reference the table.
     */
    private function rebuildTables(string $roleCheck = '', string $typeCheck = '', string $ratingCheck = '', string $resetRequestOnDelete = ''): void
    {
        $this->addSql('PRAGMA foreign_keys = OFF');
        $this->addSql('BEGIN');

        $this->rebuildTable('user', "id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, role VARCHAR(255) NOT NULL$roleCheck, first_name VARCHAR(255) NOT NULL, last_name VARCHAR(255) NOT NULL, terms_accepted_at DATETIME DEFAULT NULL, cookies_accepted_at DATETIME DEFAULT NULL, privacy_accepted_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL");
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649E7927C74 ON user (email)');

        $this->rebuildTable('chart', "id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, type VARCHAR(255) NOT NULL$typeCheck, title VARCHAR(150) DEFAULT NULL, x_axis_label VARCHAR(100) DEFAULT NULL, y_axis_label VARCHAR(100) DEFAULT NULL, show_legend BOOLEAN NOT NULL, share_token VARCHAR(64) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, category_id INTEGER NOT NULL, CONSTRAINT FK_E5562A2A12469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE");
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E5562A2AD6594DD6 ON chart (share_token)');
        $this->addSql('CREATE INDEX IDX_E5562A2A12469DE2 ON chart (category_id)');

        $this->rebuildTable('user_rating', "id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, rating VARCHAR(255) NOT NULL$ratingCheck, created_at DATETIME NOT NULL, category_id INTEGER NOT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_BDDB3D1F12469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_BDDB3D1FA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE");
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BDDB3D1F12469DE2A76ED395 ON user_rating (category_id, user_id)');
        $this->addSql('CREATE INDEX IDX_BDDB3D1F12469DE2 ON user_rating (category_id)');
        $this->addSql('CREATE INDEX IDX_BDDB3D1FA76ED395 ON user_rating (user_id)');

        $this->rebuildTable('reset_password_request', "id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, selector VARCHAR(20) NOT NULL, hashed_token VARCHAR(100) NOT NULL, requested_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_7CE748AA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)$resetRequestOnDelete NOT DEFERRABLE INITIALLY IMMEDIATE");
        $this->addSql('CREATE INDEX IDX_7CE748AA76ED395 ON reset_password_request (user_id)');

        $this->addSql('COMMIT');
        $this->addSql('PRAGMA foreign_keys = ON');
    }

    private function rebuildTable(string $table, string $definition): void
    {
        $this->addSql("CREATE TABLE new_$table ($definition)");
        $this->addSql("INSERT INTO new_$table SELECT * FROM $table");
        $this->addSql("DROP TABLE $table");
        $this->addSql("ALTER TABLE new_$table RENAME TO $table");
    }
}
