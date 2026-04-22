<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260416132243 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create Product service schema';
    }

    public function up(Schema $schema): void
    {
        // Outbox messages
        $this->addSql('CREATE TABLE outbox_messages (id VARCHAR(36) NOT NULL, aggregate_type VARCHAR(100) NOT NULL, aggregate_id VARCHAR(36) NOT NULL, event_type VARCHAR(255) NOT NULL, payload JSON NOT NULL, created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, published_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_outbox_unpublished ON outbox_messages (published_at)');
        $this->addSql('COMMENT ON COLUMN outbox_messages.created_at IS \'(DC2Type:datetimetz_immutable)\'');
        $this->addSql('COMMENT ON COLUMN outbox_messages.published_at IS \'(DC2Type:datetimetz_immutable)\'');

        // Processed messages
        $this->addSql('CREATE TABLE processed_messages (message_id VARCHAR(36) NOT NULL, processed_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, PRIMARY KEY(message_id))');
        $this->addSql('COMMENT ON COLUMN processed_messages.processed_at IS \'(DC2Type:datetimetz_immutable)\'');

        // Symfony failed transport
        $this->addSql('CREATE TABLE messenger_messages (id BIGSERIAL NOT NULL, body TEXT NOT NULL, headers TEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, available_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, delivered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_PRODUCT_MESSENGER_MESSAGES ON messenger_messages (queue_name, available_at, delivered_at, id)');
        $this->addSql('COMMENT ON COLUMN messenger_messages.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN messenger_messages.available_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN messenger_messages.delivered_at IS \'(DC2Type:datetime_immutable)\'');

        // Products
        $this->addSql('CREATE TABLE products (id VARCHAR(36) NOT NULL, name VARCHAR(255) NOT NULL, price NUMERIC(10, 2) NOT NULL, quantity INT NOT NULL, created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('COMMENT ON COLUMN products.created_at IS \'(DC2Type:datetimetz_immutable)\'');
        $this->addSql('COMMENT ON COLUMN products.updated_at IS \'(DC2Type:datetimetz_immutable)\'');

        // Product constraints
        $this->addSql('ALTER TABLE products ADD CONSTRAINT chk_products_quantity_non_negative CHECK (quantity >= 0)');
        $this->addSql('ALTER TABLE products ADD CONSTRAINT chk_products_price_non_negative CHECK (price >= 0)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE products DROP CONSTRAINT chk_products_quantity_non_negative');
        $this->addSql('ALTER TABLE products DROP CONSTRAINT chk_products_price_non_negative');
        $this->addSql('DROP TABLE outbox_messages');
        $this->addSql('DROP TABLE processed_messages');
        $this->addSql('DROP TABLE messenger_messages');
        $this->addSql('DROP TABLE products');
    }
}
