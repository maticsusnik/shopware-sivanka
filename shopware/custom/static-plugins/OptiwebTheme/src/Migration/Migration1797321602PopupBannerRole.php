<?php declare(strict_types=1);

namespace OptiwebTheme\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Gives the shop's own role ("Sivanka user") the popup banners under Content, so the
 * customer can manage them without admin rights.
 *
 * The list mirrors the privilege mapping of OptiwebPopupBanners
 * (module/optiweb-popup-banner/acl/index.js); the media privileges its editor role pulls
 * in are already part of this role. Privileges are only added, and only once: a later
 * change made in Settings > Users & permissions stays.
 */
class Migration1797321602PopupBannerRole extends MigrationStep
{
    private const ROLE_NAME = 'Sivanka user';

    private const PRIVILEGES = [
        'optiweb_popup_banner.viewer',
        'optiweb_popup_banner.editor',
        'optiweb_popup_banner.creator',
        'optiweb_popup_banner.deleter',
        'optiweb_popup_banner:read',
        'optiweb_popup_banner:create',
        'optiweb_popup_banner:update',
        'optiweb_popup_banner:delete',
        'optiweb_popup_banner_translation:read',
        'optiweb_popup_banner_translation:create',
        'optiweb_popup_banner_translation:update',
        'optiweb_popup_banner_translation:delete',
        'category:read',
        'language:read',
        'media:read',
        'media_folder:read',
        'sales_channel:read',
        'user_config:read',
        'user_config:create',
        'user_config:update',
    ];

    public function getCreationTimestamp(): int
    {
        return 1797321602;
    }

    public function update(Connection $connection): void
    {
        $roles = $connection->fetchAllKeyValue(
            'SELECT id, privileges FROM acl_role WHERE name = :name AND deleted_at IS NULL',
            ['name' => self::ROLE_NAME]
        );

        foreach ($roles as $id => $privileges) {
            $current = json_decode((string) $privileges, true, 512, \JSON_THROW_ON_ERROR);
            $updated = array_values(array_unique([...$current, ...self::PRIVILEGES]));
            sort($updated);

            $connection->update('acl_role', [
                'privileges' => json_encode($updated, \JSON_THROW_ON_ERROR),
                'updated_at' => (new \DateTimeImmutable())->format(Defaults::STORAGE_DATE_TIME_FORMAT),
            ], ['id' => $id]);
        }
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
