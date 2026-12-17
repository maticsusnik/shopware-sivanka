<?php
declare(strict_types=1);

namespace OptiwebTheme\Core\Content\Cms\DataResolvers;

use OptiwebTheme\Storefront\Subscriber\NoParentProductsSubscriber;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\FieldConfigCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Product\Aggregate\ProductVisibility\ProductVisibilityDefinition;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Content\Product\SalesChannel\ProductAvailableFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

/**
 * Products for the "Sivanka product slider". `selectionMode` decides which:
 *
 *   manual         the picked products, in the picked order
 *   from-category  products of the chosen category
 *   best-sellers   most sold first (product.sales); never-sold ones fill up, newest first
 *   newest         most recently created first
 *   on-sale        products with a list price above their price, biggest discount first
 *   random         a new sample on every (uncached) render
 *   mix            some best sellers, some new ones, the rest random, shuffled
 *
 * Every mode but manual can be narrowed to a category and to products in stock, and shows
 * `productLimit` products. Inactive products never show, in any mode.
 */
class ProductSliderResolver extends AbstractCmsElementResolver
{
    private const DEFAULT_LIMIT = 10;
    private const MAX_LIMIT = 50;

    public function __construct(private readonly SalesChannelRepository $productRepository)
    {
    }

    public function getType(): string
    {
        return 'sivanka-product-slider';
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        $config = $slot->getFieldConfig();
        $criteriaCollection = new CriteriaCollection();

        $ids = $this->productIds($config, $resolverContext->getSalesChannelContext());
        if ($ids !== []) {
            // No sorting: the result keeps the order of the ids.
            $criteria = new Criteria($ids);
            $criteria->addAssociation('cover');
            // Never a variant parent, in every mode: only simple products and variants are buyable cards.
            $criteria->addFilter(NoParentProductsSubscriber::filter());
            $criteriaCollection->add('products', ProductDefinition::class, $criteria);
        }

        // Add media criteria if image is set
        $imageId = $config->get('image')?->getValue();
        if ($imageId) {
            $mediaCriteria = new Criteria([$imageId]);
            $criteriaCollection->add('media', \Shopware\Core\Content\Media\MediaDefinition::class, $mediaCriteria);
        }

        return $criteriaCollection->all() ? $criteriaCollection : null;
    }

    /**
     * @return list<string>
     */
    private function productIds(FieldConfigCollection $config, SalesChannelContext $context): array
    {
        $mode = (string) ($config->get('selectionMode')?->getValue() ?? 'manual');

        if ($mode === 'manual') {
            return array_values(array_filter((array) ($config->get('productIds')?->getValue() ?? [])));
        }

        // Slots saved before the setting existed have no limit.
        $limit = (int) ($config->get('productLimit')?->getValue() ?? 0);
        $limit = $limit > 0 ? min($limit, self::MAX_LIMIT) : self::DEFAULT_LIMIT;

        $categoryId = $config->get('parentCategoryId')?->getValue();
        $categoryId = \is_string($categoryId) && $categoryId !== '' ? $categoryId : null;
        $base = $this->baseCriteria($categoryId, (bool) $config->get('onlyInStock')?->getValue(), $context);

        return match ($mode) {
            'best-sellers' => $this->search($base, $limit, $context, new FieldSorting('sales', FieldSorting::DESCENDING), self::newestFirst()),
            'newest' => $this->search($base, $limit, $context, self::newestFirst()),
            'on-sale' => $this->onSale($base, $limit, $context),
            'random' => $this->random($base, $limit, $context),
            'mix' => $this->mix($base, $limit, $context),
            // "from-category" shows nothing until a category is chosen.
            default => $categoryId !== null ? $this->search($base, $limit, $context) : [],
        };
    }

    private function baseCriteria(?string $categoryId, bool $onlyInStock, SalesChannelContext $context): Criteria
    {
        $criteria = new Criteria();
        $criteria->addFilter(NoParentProductsSubscriber::filter());
        $criteria->addFilter(new ProductAvailableFilter($context->getSalesChannelId(), ProductVisibilityDefinition::VISIBILITY_ALL));
        if ($categoryId !== null) {
            $criteria->addFilter(new EqualsFilter('product.categoriesRo.id', $categoryId));
        }
        if ($onlyInStock) {
            $criteria->addFilter(new RangeFilter('product.stock', [RangeFilter::GT => 0]));
        }

        return $criteria;
    }

    private static function newestFirst(): FieldSorting
    {
        return new FieldSorting('createdAt', FieldSorting::DESCENDING);
    }

    /**
     * @return list<string>
     */
    private function search(Criteria $base, ?int $limit, SalesChannelContext $context, FieldSorting ...$sortings): array
    {
        $criteria = clone $base;
        $criteria->setLimit($limit);
        $criteria->addSorting(...$sortings);

        return array_values($this->productRepository->searchIds($criteria, $context)->getIds());
    }

    /**
     * @return list<string>
     */
    private function onSale(Criteria $base, int $limit, SalesChannelContext $context): array
    {
        $criteria = clone $base;
        $criteria->addFilter(new RangeFilter('product.cheapestPrice.percentage', [RangeFilter::GT => 0]));

        return $this->search($criteria, $limit, $context, new FieldSorting('product.cheapestPrice.percentage', FieldSorting::DESCENDING));
    }

    /**
     * The DAL has no random sorting, so all matching ids are fetched (cheap: ids
     * only) and sampled here. Variants count as products of their own, as in the
     * listings.
     *
     * @param list<string> $exclude
     *
     * @return list<string>
     */
    private function random(Criteria $base, int $limit, SalesChannelContext $context, array $exclude = []): array
    {
        $ids = array_values(array_diff($this->search($base, null, $context), $exclude));
        shuffle($ids);

        return \array_slice($ids, 0, $limit);
    }

    /**
     * About 40 % best sellers (only products that really sold), 30 % new ones and
     * random products for the rest, in random order.
     *
     * @return list<string>
     */
    private function mix(Criteria $base, int $limit, SalesChannelContext $context): array
    {
        $sold = clone $base;
        $sold->addFilter(new RangeFilter('product.sales', [RangeFilter::GT => 0]));
        $ids = $this->search($sold, (int) ceil($limit * 0.4), $context, new FieldSorting('sales', FieldSorting::DESCENDING));

        // Enough of them to still have the share left after dropping the best sellers.
        $newCount = (int) floor($limit * 0.3);
        $new = $newCount > 0 ? $this->search($base, $newCount + \count($ids), $context, self::newestFirst()) : [];
        $ids = [...$ids, ...\array_slice(array_values(array_diff($new, $ids)), 0, $newCount)];

        $ids = [...$ids, ...$this->random($base, $limit - \count($ids), $context, $ids)];
        shuffle($ids);

        return $ids;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        // The slot data carries the entity collection (not the search result): an
        // EntitySearchResult is no longer an EntityCollection as of Shopware 6.8.
        $products = $result->get('products')?->getEntities();
        /** @var \Shopware\Core\Content\Media\MediaEntity|null $media */
        $media = $result->get('media')?->getEntities()->first();

        $config = $slot->getFieldConfig();
        $title = $config->get('title')?->getValue()['text'] ?? '';

        $data = new ArrayStruct([
            'products' => $products,
            'leftImage' => $media,
            'sliderConfig' => [
                'title' => ['value' => $title],
                'elMinWidth' => ['value' => ''],
                'border' => ['value' => false],
                'navigationArrows' => ['value' => 'outside'],
                'navigation' => ['value' => true],
                'addToCartButtons' => ['value' => true],
            ],
        ]);

        $slot->setData($data);
    }
}
