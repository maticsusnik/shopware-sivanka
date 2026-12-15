<?php declare(strict_types=1);

namespace OptiwebPopupBanners;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;

class OptiwebPopupBanners extends Plugin
{
    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);

        if ($uninstallContext->keepUserData()) {
            return;
        }

        $connection = $this->container?->get(Connection::class);
        if (!$connection instanceof Connection) {
            return;
        }

        $connection->executeStatement('DROP TABLE IF EXISTS `optiweb_popup_banner_translation`');
        $connection->executeStatement('DROP TABLE IF EXISTS `optiweb_popup_banner`');
    }
}
