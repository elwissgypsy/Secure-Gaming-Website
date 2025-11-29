<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250113130438 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add is_verified column to users table, add slug columns conditionally to categories and products tables, and update other schema changes.';
    }

    public function up(Schema $schema): void
    {
        // Check if the slug column exists in categories table
        $result = $this->connection->executeQuery(
            "SELECT COUNT(*) AS column_exists FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'categories' AND COLUMN_NAME = 'slug'"
        )->fetchAllAssociative();

        if ((int)$result[0]['column_exists'] === 0) {
            $this->addSql("ALTER TABLE categories ADD COLUMN slug VARCHAR(255) NOT NULL");
        }

        // Check if the slug column exists in products table
        $result = $this->connection->executeQuery(
            "SELECT COUNT(*) AS column_exists FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'products' AND COLUMN_NAME = 'slug'"
        )->fetchAllAssociative();

        if ((int)$result[0]['column_exists'] === 0) {
            $this->addSql("ALTER TABLE products ADD COLUMN slug VARCHAR(255) NOT NULL");
        }

        // Check if the 'is_verified' column exists in users table
        $result = $this->connection->executeQuery(
            "SELECT COUNT(*) AS column_exists FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'users' AND COLUMN_NAME = 'is_verified'"
        )->fetchAllAssociative();

        if ((int)$result[0]['column_exists'] === 0) {
            $this->addSql("ALTER TABLE users ADD is_verified TINYINT(1) NOT NULL");
        }

        // Check if the 'reset_token' column exists in users table
        $result = $this->connection->executeQuery(
            "SELECT COUNT(*) AS column_exists FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'users' AND COLUMN_NAME = 'reset_token'"
        )->fetchAllAssociative();

        if ((int)$result[0]['column_exists'] === 0) {
            $this->addSql("ALTER TABLE users ADD reset_token VARCHAR(100) DEFAULT NULL");
        }

        // Handle changes for coupons and orders tables
        $this->addSql('ALTER TABLE coupons CHANGE created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE orders CHANGE created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        // Remove the slug column from categories
        $this->addSql('ALTER TABLE categories DROP COLUMN slug');

        // Remove the slug column from products
        $this->addSql('ALTER TABLE products DROP COLUMN slug');

        // Remove the 'is_verified' and 'reset_token' columns from the users table
        $this->addSql('ALTER TABLE users DROP is_verified, DROP reset_token');

        // Revert changes for coupons and orders tables
        $this->addSql('ALTER TABLE coupons CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE orders CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
    }
}
