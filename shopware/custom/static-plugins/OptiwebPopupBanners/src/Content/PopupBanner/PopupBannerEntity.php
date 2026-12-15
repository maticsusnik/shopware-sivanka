<?php declare(strict_types=1);

namespace OptiwebPopupBanners\Content\PopupBanner;

use OptiwebPopupBanners\Content\PopupBanner\Aggregate\PopupBannerTranslation\PopupBannerTranslationCollection;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class PopupBannerEntity extends Entity
{
    use EntityIdTrait;

    protected string $name;

    protected bool $active = false;

    protected int $priority = 0;

    protected string $position;

    protected string $size;

    protected string $colorScheme;

    protected ?\DateTimeInterface $validFrom = null;

    protected ?\DateTimeInterface $validUntil = null;

    protected int $delaySeconds = 0;

    protected int $dismissDays = 7;

    /** @var list<string>|null */
    protected ?array $displayOn = null;

    /** @var list<string>|null */
    protected ?array $categoryIds = null;

    /** @var list<string>|null */
    protected ?array $salesChannelIds = null;

    protected ?string $mediaId = null;

    protected ?MediaEntity $media = null;

    protected bool $buttonNewTab = false;

    protected ?string $title = null;

    protected ?string $content = null;

    protected ?string $buttonLabel = null;

    protected ?string $buttonUrl = null;

    protected ?PopupBannerTranslationCollection $translations = null;

    public function getName(): string
    {
        return $this->name;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function getPosition(): string
    {
        return $this->position;
    }

    public function isBar(): bool
    {
        return \in_array($this->position, PopupBannerDefinition::BAR_POSITIONS, true);
    }

    public function getSize(): string
    {
        return $this->size;
    }

    public function getColorScheme(): string
    {
        return $this->colorScheme;
    }

    public function getValidFrom(): ?\DateTimeInterface
    {
        return $this->validFrom;
    }

    public function getValidUntil(): ?\DateTimeInterface
    {
        return $this->validUntil;
    }

    public function getDelaySeconds(): int
    {
        return $this->delaySeconds;
    }

    public function getDismissDays(): int
    {
        return $this->dismissDays;
    }

    /** @return list<string> */
    public function getDisplayOn(): array
    {
        return $this->displayOn ?? [];
    }

    /** @return list<string> */
    public function getCategoryIds(): array
    {
        return $this->categoryIds ?? [];
    }

    /** @return list<string> */
    public function getSalesChannelIds(): array
    {
        return $this->salesChannelIds ?? [];
    }

    public function getMediaId(): ?string
    {
        return $this->mediaId;
    }

    public function getMedia(): ?MediaEntity
    {
        return $this->media;
    }

    public function isButtonNewTab(): bool
    {
        return $this->buttonNewTab;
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

    public function getTranslations(): ?PopupBannerTranslationCollection
    {
        return $this->translations;
    }

    /**
     * Changes whenever the banner is saved, so a visitor who closed the old version sees the
     * edited one again.
     */
    public function getVersionStamp(): int
    {
        return ($this->updatedAt ?? $this->createdAt)?->getTimestamp() ?? 0;
    }
}
