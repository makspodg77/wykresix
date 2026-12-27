<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261227215855 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE category (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, test_date DATE NOT NULL, max_score NUMERIC(5, 2) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INTEGER NOT NULL, subject_id INTEGER NOT NULL, CONSTRAINT FK_64C19C1A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_64C19C123EDC87 FOREIGN KEY (subject_id) REFERENCES subject (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_64C19C1A76ED395 ON category (user_id)');
        $this->addSql('CREATE INDEX IDX_64C19C123EDC87 ON category (subject_id)');
        $this->addSql('CREATE TABLE chart (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, type VARCHAR(255) NOT NULL, title VARCHAR(150) DEFAULT NULL, x_axis_label VARCHAR(100) DEFAULT NULL, y_axis_label VARCHAR(100) DEFAULT NULL, show_legend BOOLEAN NOT NULL, share_token VARCHAR(64) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, category_id INTEGER NOT NULL, CONSTRAINT FK_E5562A2A12469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E5562A2AD6594DD6 ON chart (share_token)');
        $this->addSql('CREATE INDEX IDX_E5562A2A12469DE2 ON chart (category_id)');
        $this->addSql('CREATE TABLE chart_color (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, position SMALLINT NOT NULL, color CHAR(7) NOT NULL, chart_id INTEGER NOT NULL, CONSTRAINT FK_8067F7B5BEF83E0A FOREIGN KEY (chart_id) REFERENCES chart (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8067F7B5BEF83E0A462CE4F5 ON chart_color (chart_id, position)');
        $this->addSql('CREATE INDEX IDX_8067F7B5BEF83E0A ON chart_color (chart_id)');
        $this->addSql('CREATE TABLE observation (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, grade NUMERIC(5, 2) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, category_id INTEGER NOT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_C576DBE012469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_C576DBE0A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_C576DBE012469DE2A76ED395 ON observation (category_id, user_id)');
        $this->addSql('CREATE INDEX IDX_C576DBE012469DE2 ON observation (category_id)');
        $this->addSql('CREATE INDEX IDX_C576DBE0A76ED395 ON observation (user_id)');
        $this->addSql('CREATE TABLE reset_password_request (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, selector VARCHAR(20) NOT NULL, hashed_token VARCHAR(100) NOT NULL, requested_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_7CE748AA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_7CE748AA76ED395 ON reset_password_request (user_id)');
        $this->addSql('CREATE TABLE subject (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_FBCE3E7A5E237E06 ON subject (name)');
        $this->addSql('CREATE TABLE user (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, role VARCHAR(255) NOT NULL, first_name VARCHAR(255) NOT NULL, last_name VARCHAR(255) NOT NULL, terms_accepted_at DATETIME DEFAULT NULL, cookies_accepted_at DATETIME DEFAULT NULL, privacy_accepted_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649E7927C74 ON user (email)');
        $this->addSql('CREATE TABLE user_rating (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, rating VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, category_id INTEGER NOT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_BDDB3D1F12469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_BDDB3D1FA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BDDB3D1F12469DE2A76ED395 ON user_rating (category_id, user_id)');
        $this->addSql('CREATE INDEX IDX_BDDB3D1F12469DE2 ON user_rating (category_id)');
        $this->addSql('CREATE INDEX IDX_BDDB3D1FA76ED395 ON user_rating (user_id)');
        $this->addSql('CREATE TABLE messenger_messages (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, body CLOB NOT NULL, headers CLOB NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL)');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages (queue_name, available_at, delivered_at, id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE chart');
        $this->addSql('DROP TABLE chart_color');
        $this->addSql('DROP TABLE observation');
        $this->addSql('DROP TABLE reset_password_request');
        $this->addSql('DROP TABLE subject');
        $this->addSql('DROP TABLE user');
        $this->addSql('DROP TABLE user_rating');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
