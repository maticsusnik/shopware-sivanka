<?php declare(strict_types=1);

namespace OptiwebPopupBanners\Test\Unit;

use OptiwebPopupBanners\Content\PopupBanner\PopupBannerCollection;
use OptiwebPopupBanners\Content\PopupBanner\PopupBannerEntity;
use OptiwebPopupBanners\Content\PopupBanner\PopupBannerMatcher;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PopupBannerMatcher::class)]
class PopupBannerMatcherTest extends TestCase
{
    private const CHANNEL = 'channel-a';

    private PopupBannerMatcher $matcher;

    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->matcher = new PopupBannerMatcher();
        $this->now = new \DateTimeImmutable('2026-11-25 12:00:00');
    }

    public function testActiveBannerWithoutLimitsShowsOnEveryPageKind(): void
    {
        $banner = $this->banner();

        foreach (PopupBannerMatcher::KINDS as $kind) {
            static::assertTrue($this->matches($banner, $kind), $kind);
        }
    }

    public function testInactiveBannerNeverShows(): void
    {
        static::assertFalse($this->matches($this->banner(['active' => false]), 'home'));
    }

    public function testCheckoutAndAccountRoutesHaveNoKind(): void
    {
        static::assertSame('home', PopupBannerMatcher::kindForRoute('frontend.home.page'));
        static::assertNull(PopupBannerMatcher::kindForRoute('frontend.checkout.confirm.page'));
        static::assertNull(PopupBannerMatcher::kindForRoute('frontend.account.home.page'));
        static::assertNull(PopupBannerMatcher::kindForRoute(null));
    }

    public function testBannerThatEndedIsLeftOutButOneThatStartsLaterIsKept(): void
    {
        $ended = $this->banner(['validUntil' => new \DateTimeImmutable('2026-11-25 11:59:59')]);
        $later = $this->banner(['validFrom' => new \DateTimeImmutable('2026-12-01 00:00:00')]);

        static::assertFalse($this->matches($ended, 'home'));
        // Rendered into the cached page; its script shows it once the start time comes.
        static::assertTrue($this->matches($later, 'home'));
    }

    public function testSalesChannelLimit(): void
    {
        static::assertTrue($this->matches($this->banner(['salesChannelIds' => [self::CHANNEL]]), 'home'));
        static::assertFalse($this->matches($this->banner(['salesChannelIds' => ['channel-b']]), 'home'));
    }

    public function testPageKindLimit(): void
    {
        $banner = $this->banner(['displayOn' => ['home', 'cart']]);

        static::assertTrue($this->matches($banner, 'home'));
        static::assertTrue($this->matches($banner, 'cart'));
        static::assertFalse($this->matches($banner, 'product'));
    }

    public function testCategoryLimitMatchesTheCategoryOrAnyParentAndSkipsPagesWithoutCategory(): void
    {
        $banner = $this->banner(['categoryIds' => ['forklifts']]);

        static::assertTrue($this->matches($banner, 'category', ['hand-pallet-trucks', 'forklifts', 'root']));
        static::assertTrue($this->matches($banner, 'product', ['forklifts']));
        static::assertFalse($this->matches($banner, 'category', ['shelving', 'root']));
        static::assertFalse($this->matches($banner, 'home'));
    }

    public function testSelectKeepsTheHighestPriorityBannerPerPosition(): void
    {
        $low = $this->banner(['id' => 'low', 'name' => 'a', 'priority' => 1, 'position' => 'center']);
        $high = $this->banner(['id' => 'high', 'name' => 'b', 'priority' => 5, 'position' => 'center']);
        $bar = $this->banner(['id' => 'bar', 'name' => 'c', 'priority' => 0, 'position' => 'above-header']);
        $off = $this->banner(['id' => 'off', 'name' => 'd', 'priority' => 9, 'position' => 'bottom-left', 'active' => false]);

        $selected = $this->matcher->select(
            new PopupBannerCollection([$low, $high, $bar, $off]),
            'home',
            [],
            self::CHANNEL,
            $this->now,
        );

        static::assertSame(['high', 'bar'], array_map(static fn (PopupBannerEntity $b): string => $b->getId(), $selected));
    }

    /**
     * @param list<string> $categories
     */
    private function matches(PopupBannerEntity $banner, string $kind, array $categories = []): bool
    {
        return $this->matcher->matches($banner, $kind, $categories, self::CHANNEL, $this->now);
    }

    /**
     * @param array<string, mixed> $values
     */
    private function banner(array $values = []): PopupBannerEntity
    {
        $banner = new PopupBannerEntity();
        $banner->assign(array_merge([
            'id' => 'banner-' . bin2hex(random_bytes(4)),
            'name' => 'Banner',
            'active' => true,
            'priority' => 0,
            'position' => 'center',
            'size' => 'm',
            'colorScheme' => 'light',
        ], $values));

        return $banner;
    }
}
