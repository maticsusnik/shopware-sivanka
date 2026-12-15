<?php declare(strict_types=1);

namespace OptiwebPopupBanners\Content\PopupBanner\Aggregate\PopupBannerTranslation;

use OptiwebPopupBanners\Content\PopupBanner\PopupBannerDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityTranslationDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\AllowHtml;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

class PopupBannerTranslationDefinition extends EntityTranslationDefinition
{
    public const ENTITY_NAME = 'optiweb_popup_banner_translation';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return PopupBannerTranslationEntity::class;
    }

    public function getCollectionClass(): string
    {
        return PopupBannerTranslationCollection::class;
    }

    protected function getParentDefinitionClass(): string
    {
        return PopupBannerDefinition::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new StringField('title', 'title'))->addFlags(new ApiAware()),
            (new LongTextField('content', 'content'))->addFlags(new ApiAware(), new AllowHtml()),
            (new StringField('button_label', 'buttonLabel'))->addFlags(new ApiAware()),
            (new StringField('button_url', 'buttonUrl', 2048))->addFlags(new ApiAware()),
        ]);
    }
}
