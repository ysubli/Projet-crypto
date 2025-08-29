<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250829141205 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE cryptocurrencies (id INT AUTO_INCREMENT NOT NULL, symbol VARCHAR(50) NOT NULL, name VARCHAR(100) NOT NULL, current_price NUMERIC(20, 8) NOT NULL, last_updated DATETIME NOT NULL, is_active TINYINT(1) NOT NULL, description VARCHAR(255) DEFAULT NULL, logo_url VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_9C0BDF0CECC836F9 (symbol), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE price_history (id INT AUTO_INCREMENT NOT NULL, cryptocurrency_id INT NOT NULL, price NUMERIC(20, 8) NOT NULL, recorded_at DATETIME NOT NULL, `interval` VARCHAR(20) NOT NULL, INDEX IDX_4C9CB817583FC03A (cryptocurrency_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE transactions (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, cryptocurrency_id INT NOT NULL, from_user_id INT DEFAULT NULL, to_user_id INT DEFAULT NULL, type VARCHAR(20) NOT NULL, amount NUMERIC(20, 8) NOT NULL, price_per_unit NUMERIC(20, 8) NOT NULL, total_value NUMERIC(20, 8) NOT NULL, created_at DATETIME NOT NULL, notes LONGTEXT DEFAULT NULL, transaction_hash VARCHAR(100) DEFAULT NULL, is_visible TINYINT(1) NOT NULL, INDEX IDX_EAA81A4CA76ED395 (user_id), INDEX IDX_EAA81A4C583FC03A (cryptocurrency_id), INDEX IDX_EAA81A4C2130303A (from_user_id), INDEX IDX_EAA81A4C29F6EE60 (to_user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL COMMENT \'(DC2Type:json)\', password VARCHAR(255) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, is_active TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE wallets (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, cryptocurrency_id INT NOT NULL, balance NUMERIC(20, 8) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_967AAA6CA76ED395 (user_id), INDEX IDX_967AAA6C583FC03A (cryptocurrency_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE price_history ADD CONSTRAINT FK_4C9CB817583FC03A FOREIGN KEY (cryptocurrency_id) REFERENCES cryptocurrencies (id)');
        $this->addSql('ALTER TABLE transactions ADD CONSTRAINT FK_EAA81A4CA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE transactions ADD CONSTRAINT FK_EAA81A4C583FC03A FOREIGN KEY (cryptocurrency_id) REFERENCES cryptocurrencies (id)');
        $this->addSql('ALTER TABLE transactions ADD CONSTRAINT FK_EAA81A4C2130303A FOREIGN KEY (from_user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE transactions ADD CONSTRAINT FK_EAA81A4C29F6EE60 FOREIGN KEY (to_user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE wallets ADD CONSTRAINT FK_967AAA6CA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE wallets ADD CONSTRAINT FK_967AAA6C583FC03A FOREIGN KEY (cryptocurrency_id) REFERENCES cryptocurrencies (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE price_history DROP FOREIGN KEY FK_4C9CB817583FC03A');
        $this->addSql('ALTER TABLE transactions DROP FOREIGN KEY FK_EAA81A4CA76ED395');
        $this->addSql('ALTER TABLE transactions DROP FOREIGN KEY FK_EAA81A4C583FC03A');
        $this->addSql('ALTER TABLE transactions DROP FOREIGN KEY FK_EAA81A4C2130303A');
        $this->addSql('ALTER TABLE transactions DROP FOREIGN KEY FK_EAA81A4C29F6EE60');
        $this->addSql('ALTER TABLE wallets DROP FOREIGN KEY FK_967AAA6CA76ED395');
        $this->addSql('ALTER TABLE wallets DROP FOREIGN KEY FK_967AAA6C583FC03A');
        $this->addSql('DROP TABLE cryptocurrencies');
        $this->addSql('DROP TABLE price_history');
        $this->addSql('DROP TABLE transactions');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE wallets');
    }
}
