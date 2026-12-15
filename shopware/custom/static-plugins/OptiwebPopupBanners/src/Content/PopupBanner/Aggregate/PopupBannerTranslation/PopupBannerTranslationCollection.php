<?php declare(strict_types=1);

namespace OptiwebPopupBanners\Content\PopupBanner\Aggregate\PopupBannerTranslation;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<PopupBannerTranslationEntity>
 */
class PopupBannerTranslationCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return PopupBannerTranslationEntity::class;
    }
}
