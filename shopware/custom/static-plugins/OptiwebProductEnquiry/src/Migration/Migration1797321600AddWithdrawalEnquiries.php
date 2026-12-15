<?php declare(strict_types=1);

namespace OptiwebProductEnquiry\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Lets the enquiry list hold contract withdrawals ("Odstop od pogodbe") next to the
 * product enquiries: a `type`, the order number the customer typed in, and product
 * columns that may stay empty.
 *
 * Only widens the table, so the release still serving during a deploy keeps working.
 */
class Migration1797321600AddWithdrawalEnquiries extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1797321600;
    }

    public function update(Connection $connection): void
    {
        $this->addColumn($connection, 'product_enquiry', 'type', 'VARCHAR(32)', false, '\'product\'');
        $this->addColumn($connection, 'product_enquiry', 'order_number', 'VARCHAR(255)');

        $connection->executeStatement('
            ALTER TABLE `product_enquiry`
                MODIFY `product_name` VARCHAR(255) NULL,
                MODIFY `product_number` VARCHAR(255) NULL
        ');
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
