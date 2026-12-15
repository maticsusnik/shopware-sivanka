<?php declare(strict_types=1);

namespace OptiwebPopupBanners\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * One row per banner, the visitor-facing copy in the translation table.
 *
 * `display_on`, `category_ids` and `sales_channel_ids` are JSON id/keyword lists rather than
 * mapping tables: they are only read to decide whether a banner shows on a page, never
 * queried from the other side, and an empty list means "everywhere".
 */
class Migration1795700000CreatePopupBanner extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1795700000;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(<<<SQL
CREATE TABLE IF NOT EXISTS `optiweb_popup_banner` (
    `id` BINARY(16) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `active` TINYINT(1) NOT NULL DEFAULT 0,
    `priority` INT NOT NULL DEFAULT 0,
    `position` VARCHAR(32) NOT NULL DEFAULT 'center',
    `size` VARCHAR(8) NOT NULL DEFAULT 'm',
    `color_scheme` VARCHAR(16) NOT NULL DEFAULT 'light',
    `valid_from` DATETIME(3) NULL,
    `valid_until` DATETIME(3) NULL,
    `delay_seconds` INT NOT NULL DEFAULT 0,
    `dismiss_days` INT NOT NULL DEFAULT 7,
    `display_on` JSON NULL,
    `category_ids` JSON NULL,
    `sales_channel_ids` JSON NULL,
    `media_id` BINARY(16) NULL,
    `button_new_tab` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME(3) NOT NULL,
    `updated_at` DATETIME(3) NULL,
    PRIMARY KEY (`id`),
    KEY `idx.optiweb_popup_banner.active` (`active`),
    CONSTRAINT `json.optiweb_popup_banner.display_on` CHECK (JSON_VALID(`display_on`)),
    CONSTRAINT `json.optiweb_popup_banner.category_ids` CHECK (JSON_VALID(`category_ids`)),
    CONSTRAINT `json.optiweb_popup_banner.sales_channel_ids` CHECK (JSON_VALID(`sales_channel_ids`)),
    CONSTRAINT `fk.optiweb_popup_banner.media_id`
        FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE utf8mb4_unicode_ci;
SQL
        );

        $connection->executeStatement(<<<SQL
CREATE TABLE IF NOT EXISTS `optiweb_popup_banner_translation` (
    `optiweb_popup_banner_id` BINARY(16) NOT NULL,
    `language_id` BINARY(16) NOT NULL,
    `title` VARCHAR(255) NULL,
    `content` LONGTEXT NULL,
    `button_label` VARCHAR(255) NULL,
    `button_url` VARCHAR(2048) NULL,
    `created_at` DATETIME(3) NOT NULL,
    `updated_at` DATETIME(3) NULL,
    PRIMARY KEY (`optiweb_popup_banner_id`, `language_id`),
    CONSTRAINT `fk.optiweb_popup_banner_translation.optiweb_popup_banner_id`
        FOREIGN KEY (`optiweb_popup_banner_id`) REFERENCES `optiweb_popup_banner` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk.optiweb_popup_banner_translation.language_id`
        FOREIGN KEY (`language_id`) REFERENCES `language` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE utf8mb4_unicode_ci;
SQL
        );
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
