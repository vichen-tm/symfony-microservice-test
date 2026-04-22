<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260417120344 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create Order service schema';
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

        // Orders and items
        $this->addSql('CREATE TABLE order_items (id VARCHAR(36) NOT NULL, order_id VARCHAR(36) NOT NULL, product_id VARCHAR(36) NOT NULL, product_name VARCHAR(255) NOT NULL, product_price NUMERIC(10, 2) NOT NULL, requested_quantity INT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_62809DB08D9F6D38 ON order_items (order_id)');
        $this->addSql('CREATE TABLE orders (id VARCHAR(36) NOT NULL, customer_name VARCHAR(255) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT \'PENDING\', reject_reason VARCHAR(255) DEFAULT NULL, created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('COMMENT ON COLUMN orders.created_at IS \'(DC2Type:datetimetz_immutable)\'');
        $this->addSql('COMMENT ON COLUMN orders.updated_at IS \'(DC2Type:datetimetz_immutable)\'');

        // Product projection
        $this->addSql('CREATE TABLE product_projections (id VARCHAR(36) NOT NULL, name VARCHAR(255) NOT NULL, price NUMERIC(10, 2) NOT NULL, quantity INT NOT NULL, updated_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('COMMENT ON COLUMN product_projections.updated_at IS \'(DC2Type:datetimetz_immutable)\'');

        // Symfony failed transport
        $this->addSql('CREATE TABLE messenger_messages (id BIGSERIAL NOT NULL, body TEXT NOT NULL, headers TEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, available_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, delivered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_ORDER_MESSENGER_MESSAGES ON messenger_messages (queue_name, available_at, delivered_at, id)');
        $this->addSql('COMMENT ON COLUMN messenger_messages.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN messenger_messages.available_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN messenger_messages.delivered_at IS \'(DC2Type:datetime_immutable)\'');

        // Foreign keys
        $this->addSql('ALTER TABLE order_items ADD CONSTRAINT FK_62809DB08D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE order_items DROP CONSTRAINT FK_62809DB08D9F6D38');
        $this->addSql('DROP TABLE outbox_messages');
        $this->addSql('DROP TABLE processed_messages');
        $this->addSql('DROP TABLE order_items');
        $this->addSql('DROP TABLE orders');
        $this->addSql('DROP TABLE product_projections');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
