<?php declare(strict_types=1);

namespace OptiwebPopupBanners\Content\PopupBanner;

/**
 * Decides which banners belong on a page. Pure: it gets the page's kind and categories, not
 * the request, so it is unit-tested without a kernel.
 *
 * Page kinds (`displayOn`), each a group of storefront routes:
 *
 *     home      the start page
 *     category  category listings and content pages (everything under the navigation)
 *     product   product detail pages
 *     search    search results
 *     cart      the cart page
 *
 * An empty `displayOn` means every one of them. Checkout, account and login pages are never
 * a kind, so no banner ever interrupts paying or signing in.
 *
 * `categoryIds` narrows category and product pages to those categories and everything below
 * them (a product counts when any of its categories does). A banner with categories set does
 * not show on the start, search or cart page, which belong to no category.
 *
 * Date windows are deliberately not checked here: pages are HTTP-cached, so a banner that
 * starts tomorrow is rendered today and its own script shows it once the time comes (see
 * `popup-banner.plugin.js`). Only banners already over are left out.
 */
class PopupBannerMatcher
{
    public const KIND_HOME = 'home';
    public const KIND_CATEGORY = 'category';
    public const KIND_PRODUCT = 'product';
    public const KIND_SEARCH = 'search';
    public const KIND_CART = 'cart';

    public const KINDS = [self::KIND_HOME, self::KIND_CATEGORY, self::KIND_PRODUCT, self::KIND_SEARCH, self::KIND_CART];

    private const ROUTE_KINDS = [
        'frontend.home.page' => self::KIND_HOME,
        'frontend.navigation.page' => self::KIND_CATEGORY,
        'frontend.detail.page' => self::KIND_PRODUCT,
        'frontend.search.page' => self::KIND_SEARCH,
        'frontend.checkout.cart.page' => self::KIND_CART,
    ];

    public static function kindForRoute(?string $route): ?string
    {
        return $route !== null ? (self::ROUTE_KINDS[$route] ?? null) : null;
    }

    /**
     * @param list<string> $pageCategoryIds the category (with its parents) or the product's category tree
     */
    public function matches(
        PopupBannerEntity $banner,
        string $kind,
        array $pageCategoryIds,
        string $salesChannelId,
        \DateTimeInterface $now
    ): bool {
        if (!$banner->isActive()) {
            return false;
        }

        $until = $banner->getValidUntil();
        if ($until !== null && $until <= $now) {
            return false;
        }

        $channels = $banner->getSalesChannelIds();
        if ($channels !== [] && !\in_array($salesChannelId, $channels, true)) {
            return false;
        }

        $kinds = $banner->getDisplayOn();
        if ($kinds !== [] && !\in_array($kind, $kinds, true)) {
            return false;
        }

        $categories = $banner->getCategoryIds();
        if ($categories !== []) {
            return array_intersect($categories, $pageCategoryIds) !== [];
        }

        return true;
    }

    /**
     * Matching banners, highest priority first. Only one banner per position: two popups in
     * the same corner would sit on top of each other.
     *
     * @param list<string> $pageCategoryIds
     *
     * @return list<PopupBannerEntity>
     */
    public function select(
        PopupBannerCollection $banners,
        string $kind,
        array $pageCategoryIds,
        string $salesChannelId,
        \DateTimeInterface $now
    ): array {
        $matching = array_values(array_filter(
            $banners->getElements(),
            fn (PopupBannerEntity $banner): bool => $this->matches($banner, $kind, $pageCategoryIds, $salesChannelId, $now)
        ));

        usort($matching, static fn (PopupBannerEntity $a, PopupBannerEntity $b): int => [$b->getPriority(), $a->getName()] <=> [$a->getPriority(), $b->getName()]);

        $byPosition = [];
        foreach ($matching as $banner) {
            $byPosition[$banner->getPosition()] ??= $banner;
        }

        return array_values($byPosition);
    }
}
