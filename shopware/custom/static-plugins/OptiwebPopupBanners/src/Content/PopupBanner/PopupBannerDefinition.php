<?php declare(strict_types=1);

namespace OptiwebPopupBanners\Content\PopupBanner;

use OptiwebPopupBanners\Content\PopupBanner\Aggregate\PopupBannerTranslation\PopupBannerTranslationDefinition;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\AllowHtml;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ListField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslatedField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslationsAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

class PopupBannerDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'optiweb_popup_banner';

    public const POSITION_ABOVE_HEADER = 'above-header';
    public const POSITION_BOTTOM_BAR = 'bottom-bar';
    public const POSITION_CENTER = 'center';
    public const POSITION_TOP_LEFT = 'top-left';
    public const POSITION_TOP_RIGHT = 'top-right';
    public const POSITION_BOTTOM_LEFT = 'bottom-left';
    public const POSITION_BOTTOM_RIGHT = 'bottom-right';

    public const POSITIONS = [
        self::POSITION_ABOVE_HEADER,
        self::POSITION_BOTTOM_BAR,
        self::POSITION_CENTER,
        self::POSITION_TOP_LEFT,
        self::POSITION_TOP_RIGHT,
        self::POSITION_BOTTOM_LEFT,
        self::POSITION_BOTTOM_RIGHT,
    ];

    /** Bars run the full width of the page; size does not apply to them. */
    public const BAR_POSITIONS = [self::POSITION_ABOVE_HEADER, self::POSITION_BOTTOM_BAR];

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return PopupBannerEntity::class;
    }

    public function getCollectionClass(): string
    {
        return PopupBannerCollection::class;
    }

    public function getDefaults(): array
    {
        return [
            'active' => false,
            'priority' => 0,
            'position' => self::POSITION_CENTER,
            'size' => 'm',
            'colorScheme' => 'light',
            'delaySeconds' => 0,
            'dismissDays' => 7,
            'buttonNewTab' => false,
        ];
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required(), new ApiAware()),
            (new StringField('name', 'name'))->addFlags(new Required(), new ApiAware()),
            (new BoolField('active', 'active'))->addFlags(new ApiAware()),
            (new IntField('priority', 'priority'))->addFlags(new ApiAware()),
            (new StringField('position', 'position', 32))->addFlags(new Required(), new ApiAware()),
            (new StringField('size', 'size', 8))->addFlags(new Required(), new ApiAware()),
            (new StringField('color_scheme', 'colorScheme', 16))->addFlags(new Required(), new ApiAware()),
            (new DateTimeField('valid_from', 'validFrom'))->addFlags(new ApiAware()),
            (new DateTimeField('valid_until', 'validUntil'))->addFlags(new ApiAware()),
            (new IntField('delay_seconds', 'delaySeconds', 0))->addFlags(new ApiAware()),
            (new IntField('dismiss_days', 'dismissDays', 0))->addFlags(new ApiAware()),
            (new ListField('display_on', 'displayOn', StringField::class))->addFlags(new ApiAware()),
            (new ListField('category_ids', 'categoryIds', IdField::class))->addFlags(new ApiAware()),
            (new ListField('sales_channel_ids', 'salesChannelIds', IdField::class))->addFlags(new ApiAware()),
            (new FkField('media_id', 'mediaId', MediaDefinition::class))->addFlags(new ApiAware()),
            (new BoolField('button_new_tab', 'buttonNewTab'))->addFlags(new ApiAware()),

            (new TranslatedField('title'))->addFlags(new ApiAware()),
            (new TranslatedField('content'))->addFlags(new ApiAware(), new AllowHtml()),
            (new TranslatedField('buttonLabel'))->addFlags(new ApiAware()),
            (new TranslatedField('buttonUrl'))->addFlags(new ApiAware()),

            (new ManyToOneAssociationField('media', 'media_id', MediaDefinition::class, 'id', false))->addFlags(new ApiAware()),
            (new TranslationsAssociationField(PopupBannerTranslationDefinition::class, 'optiweb_popup_banner_id'))->addFlags(new Required(), new ApiAware()),
        ]);
    }
}
