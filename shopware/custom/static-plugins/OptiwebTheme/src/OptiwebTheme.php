<?php declare(strict_types=1);

namespace OptiwebTheme;

use OptiwebTheme\Setup\WithdrawalPageInstaller;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UpdateContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Framework\ThemeInterface;

class OptiwebTheme extends Plugin implements ThemeInterface
{
    public function postUpdate(UpdateContext $updateContext): void
    {
        parent::postUpdate($updateContext);

        // Once, on the update that introduces the page: deleted later, it stays deleted.
        if ($this->container === null || version_compare($updateContext->getCurrentPluginVersion(), '1.4.0', '>=')) {
            return;
        }

        (new WithdrawalPageInstaller(
            $this->container->get('cms_page.repository'),
            $this->container->get('category.repository'),
            $this->container->get('sales_channel.repository'),
            $this->container->get(SystemConfigService::class),
        ))->install($updateContext->getContext());
    }
}
