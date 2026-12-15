<?php declare(strict_types=1);

namespace OptiwebPopupBanners\Content\PopupBanner;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<PopupBannerEntity>
 */
class PopupBannerCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return PopupBannerEntity::class;
    }
}
