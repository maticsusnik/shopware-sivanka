<?php declare(strict_types=1);

namespace OptiwebPopupBanners\Subscriber;

use OptiwebPopupBanners\Content\PopupBanner\PopupBannerCollection;
use OptiwebPopupBanners\Content\PopupBanner\PopupBannerDefinition;
use OptiwebPopupBanners\Content\PopupBanner\PopupBannerMatcher;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Cookie\Event\CookieGroupCollectEvent;
use Shopware\Core\Content\Cookie\Service\CookieProvider;
use Shopware\Core\Content\Cookie\Struct\CookieEntry;
use Shopware\Core\Content\Cookie\Struct\CookieEntryCollection;
use Shopware\Core\Framework\Adapter\Cache\CacheInvalidator;
use Shopware\Core\Framework\Adapter\Cache\CacheTagCollector;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityDeletedEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Storefront\Event\StorefrontRenderEvent;
use Shopware\Storefront\Page\Navigation\NavigationPage;
use Shopware\Storefront\Page\Product\ProductPage;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Hands the banners that belong on a page to the template (`owPopupBanners`), registers the
 * dismissal cookie in the cookie consent, and clears the page cache when a banner is saved.
 *
 * Pages are HTTP-cached, so every page that asked for banners carries the cache tag
 * `optiweb-popup-banner`; saving or deleting a banner invalidates exactly those pages and the
 * change is live on the next request.
 */
class PopupBannerSubscriber implements EventSubscriberInterface
{
    public const CACHE_TAG = 'optiweb-popup-banner';

    /** One cookie for all banners: `{"<id>": [<version>, <until unix time>], …}`. */
    public const COOKIE = 'ow-popup-banners';

    /**
     * @param EntityRepository<PopupBannerCollection> $bannerRepository
     */
    public function __construct(
        private readonly EntityRepository $bannerRepository,
        private readonly PopupBannerMatcher $matcher,
        private readonly CacheTagCollector $cacheTagCollector,
        private readonly CacheInvalidator $cacheInvalidator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            StorefrontRenderEvent::class => 'onStorefrontRender',
            CookieGroupCollectEvent::class => 'onCookieGroupCollect',
            PopupBannerDefinition::ENTITY_NAME . '.written' => 'onBannerChanged',
            PopupBannerDefinition::ENTITY_NAME . '_translation.written' => 'onBannerChanged',
            PopupBannerDefinition::ENTITY_NAME . '.deleted' => 'onBannerChanged',
        ];
    }

    public function onStorefrontRender(StorefrontRenderEvent $event): void
    {
        $request = $event->getRequest();
        $kind = PopupBannerMatcher::kindForRoute($request->attributes->get('_route'));
        if ($kind === null) {
            return;
        }

        $this->cacheTagCollector->addTag(self::CACHE_TAG);

        $salesChannelContext = $event->getSalesChannelContext();

        $criteria = new Criteria();
        $criteria->setTitle('optiweb-popup-banners::storefront');
        $criteria->addFilter(new EqualsFilter('active', true));
        $criteria->addAssociation('media');

        /** @var PopupBannerCollection $banners */
        $banners = $this->bannerRepository->search($criteria, $salesChannelContext->getContext())->getEntities();
        if ($banners->count() === 0) {
            return;
        }

        $selected = $this->matcher->select(
            $banners,
            $kind,
            $this->pageCategoryIds($event->getParameters()['page'] ?? null),
            $salesChannelContext->getSalesChannelId(),
            new \DateTimeImmutable(),
        );

        if ($selected !== []) {
            $event->setParameter('owPopupBanners', $selected);
        }
    }

    public function onCookieGroupCollect(CookieGroupCollectEvent $event): void
    {
        $required = $event->cookieGroupCollection->get(CookieProvider::SNIPPET_NAME_COOKIE_GROUP_REQUIRED);
        if ($required === null) {
            return;
        }

        $entry = new CookieEntry(self::COOKIE);
        $entry->name = 'optiwebPopupBanners.cookieName';
        $entry->description = 'optiwebPopupBanners.cookieDescription';

        $entries = $required->getEntries() ?? new CookieEntryCollection();
        $entries->add($entry);
        $required->setEntries($entries);
    }

    public function onBannerChanged(EntityWrittenEvent|EntityDeletedEvent $event): void
    {
        $this->cacheInvalidator->invalidate([self::CACHE_TAG]);
    }

    /**
     * @return list<string>
     */
    private function pageCategoryIds(mixed $page): array
    {
        if ($page instanceof NavigationPage) {
            $category = $page->getCategory();
            if ($category instanceof CategoryEntity) {
                return $this->withPath($category->getId(), $category->getPath());
            }

            $id = $page->getNavigationId();

            return $id !== null ? [$id] : [];
        }

        if ($page instanceof ProductPage) {
            $product = $page->getProduct();
            $tree = $product->getCategoryTree() ?? [];

            return array_values(array_unique([...$tree, ...($product->getCategoryIds() ?? [])]));
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private function withPath(string $id, ?string $path): array
    {
        $parents = $path !== null ? array_filter(explode('|', $path)) : [];

        return array_values(array_unique([$id, ...$parents]));
    }
}
