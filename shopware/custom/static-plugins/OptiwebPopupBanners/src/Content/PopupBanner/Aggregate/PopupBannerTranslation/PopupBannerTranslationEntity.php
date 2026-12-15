<?php declare(strict_types=1);

namespace OptiwebPopupBanners\Content\PopupBanner\Aggregate\PopupBannerTranslation;

use OptiwebPopupBanners\Content\PopupBanner\PopupBannerEntity;
use Shopware\Core\Framework\DataAbstractionLayer\TranslationEntity;

class PopupBannerTranslationEntity extends TranslationEntity
{
    protected string $optiwebPopupBannerId;

    protected ?PopupBannerEntity $optiwebPopupBanner = null;

    protected ?string $title = null;

    protected ?string $content = null;

    protected ?string $buttonLabel = null;

    protected ?string $buttonUrl = null;

    public function getOptiwebPopupBannerId(): string
    {
        return $this->optiwebPopupBannerId;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function getButtonLabel(): ?string
    {
        return $this->buttonLabel;
    }

    public function getButtonUrl(): ?string
    {
        return $this->buttonUrl;
    }
}
