<?php declare(strict_types=1);

namespace OptiwebTheme\Setup;

use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Creates the standalone page "Odstop od pogodbe": its own layout (copy + Shopware's
 * withdrawal form) on its own category, kept out of the menu like the other legal pages,
 * and switches on the footer button that links to it.
 *
 * Runs once, from OptiwebTheme::postUpdate(). Through the DAL rather than a migration, so
 * the category tree and the SEO URL are indexed like for a page made in the admin.
 */
class WithdrawalPageInstaller
{
    private const CMS_PAGE_ID = '01a3f2c7d4e07b6c9a51c8e2f7036b10';
    private const CATEGORY_ID = '01a3f2c7d4e07b6c9a51c8e2f7036b11';

    public function __construct(
        private readonly EntityRepository $cmsPageRepository,
        private readonly EntityRepository $categoryRepository,
        private readonly EntityRepository $salesChannelRepository,
        private readonly SystemConfigService $systemConfig,
    ) {
    }

    public function install(Context $context): void
    {
        if ($this->categoryRepository->searchIds(new Criteria([self::CATEGORY_ID]), $context)->firstId() !== null) {
            return;
        }

        $rootId = $this->storefrontRootId($context);
        if ($rootId === null) {
            return;
        }

        $this->cmsPageRepository->upsert([[
            'id' => self::CMS_PAGE_ID,
            'type' => 'page',
            'name' => 'Odstop od pogodbe',
            'sections' => [[
                'position' => 0,
                'type' => 'default',
                'sizingMode' => 'boxed',
                'cssClass' => 'sv-content-page',
                'blocks' => [
                    $this->block(0, 'text', 'text', [
                        'content' => ['source' => 'static', 'value' => $this->copy($context)],
                        'verticalAlign' => ['source' => 'static', 'value' => null],
                    ]),
                    $this->block(1, 'form', 'form', [
                        'type' => ['source' => 'static', 'value' => 'revocationRequest'],
                        'title' => ['source' => 'static', 'value' => ''],
                        // Empty: the shop's address from Settings > Basic information.
                        'mailReceiver' => ['source' => 'static', 'value' => []],
                        'defaultMailReceiver' => ['source' => 'static', 'value' => true],
                        'confirmationText' => ['source' => 'static', 'value' => ''],
                    ]),
                ],
            ]],
        ]], $context);

        $this->categoryRepository->create([[
            'id' => self::CATEGORY_ID,
            'parentId' => $rootId,
            'afterCategoryId' => $this->lastChildId($rootId, $context),
            'type' => CategoryDefinition::TYPE_PAGE,
            'name' => 'Odstop od pogodbe',
            'active' => true,
            'visible' => false,
            'cmsPageId' => self::CMS_PAGE_ID,
            'metaTitle' => 'Odstop od pogodbe',
            'metaDescription' => 'Obrazec za odstop od pogodbe in navodila za vračilo blaga, kupljenega v spletni trgovini Šivanka.',
        ]], $context);

        $this->systemConfig->set('core.basicInformation.revocationRequestPage', self::CMS_PAGE_ID);
        $this->systemConfig->set('core.basicInformation.showRevocationButton', true);
    }

    /**
     * @param array<string, array{source: string, value: mixed}> $config
     *
     * @return array<string, mixed>
     */
    private function block(int $position, string $blockType, string $elementType, array $config): array
    {
        return [
            'position' => $position,
            'type' => $blockType,
            'sectionPosition' => 'main',
            'marginTop' => '20px',
            'marginBottom' => '20px',
            'marginLeft' => '20px',
            'marginRight' => '20px',
            'backgroundMediaMode' => 'cover',
            'slots' => [['type' => $elementType, 'slot' => 'content', 'config' => $config]],
        ];
    }

    private function storefrontRootId(Context $context): ?string
    {
        $criteria = (new Criteria())
            ->addFilter(new EqualsFilter('typeId', Defaults::SALES_CHANNEL_TYPE_STOREFRONT))
            ->addFilter(new EqualsFilter('active', true))
            ->setLimit(1);

        return $this->salesChannelRepository->search($criteria, $context)->first()?->getNavigationCategoryId();
    }

    private function lastChildId(string $parentId, Context $context): ?string
    {
        $children = $this->categoryRepository
            ->search((new Criteria())->addFilter(new EqualsFilter('parentId', $parentId)), $context)
            ->getEntities();

        $predecessors = $children->map(static fn ($category) => $category->getAfterCategoryId());
        foreach ($children as $child) {
            if (!\in_array($child->getId(), $predecessors, true)) {
                return $child->getId();
            }
        }

        return null;
    }

    /**
     * Deadlines, address and exceptions follow point 8 of the shop's terms ("Splošni pogoji
     * poslovanja"); edit both together.
     */
    private function copy(Context $context): string
    {
        $terms = 'splošnih pogojih poslovanja';
        $termsCategoryId = $this->categoryIdForLayout($this->systemConfig->getString('core.basicInformation.tosPage'), $context);
        if ($termsCategoryId !== null) {
            // Shopware's placeholder for a category link, replaced by the SEO URL on render.
            $terms = \sprintf('<a href="124c71d524604ccbad6042edce3ac799/navigation/%s#">%s</a>', $termsCategoryId, $terms);
        }

        return <<<HTML
<h2>Odstop od pogodbe</h2>
<p>Kot potrošnik lahko v <strong>14 dneh</strong> od dneva, ko ste prejeli blago (pri naročilu več kosov, dobavljenih ločeno: od prejema zadnjega kosa), brez navedbe razloga odstopite od pogodbe. Odstop nam najhitreje sporočite s spodnjim obrazcem, lahko pa tudi po e-pošti na <a href="mailto:info@sivanka.com">info@sivanka.com</a> ali po pošti.</p>
<h3>Kako oddate obrazec</h3>
<ol>
<li>Vpišite ime, priimek in e-naslov, s katerim ste oddali naročilo.</li>
<li>Vpišite številko naročila. Najdete jo v potrditvi naročila, ki ste jo prejeli po e-pošti, ali v svojem uporabniškem računu.</li>
<li>V opombo napišite, katere izdelke vračate. Če vračate celotno naročilo, je opomba lahko prazna.</li>
</ol>
<h3>Kaj sledi</h3>
<ul>
<li>Na vaš e-naslov pošljemo potrdilo, da smo izjavo o odstopu prejeli.</li>
<li>Blago nam vrnite najpozneje v 14 dneh po sporočilu o odstopu, po pošti ali osebno, na naslov: Trgovina Šivanka, Cesta Staneta Žagarja 32, 4000 Kranj. Strošek vračila krijete sami.</li>
<li>Kupnino vrnemo najpozneje v 14 dneh od prejema izjave o odstopu. Vračilo lahko zadržimo, dokler blaga ne prejmemo ali dokler ne dokažete, da ste ga odposlali.</li>
</ul>
<h3>Kdaj odstop ni mogoč</h3>
<p>Pravica do odstopa med drugim ne velja za blago, izdelano ali prilagojeno po vaših navodilih, <strong>zlasti za blago v metraži, ki ga odrežemo na želeno dolžino</strong>, in za kupce, ki niso potrošniki. Vse pogoje in izjeme preberite v {$terms}.</p>
HTML;
    }

    private function categoryIdForLayout(string $cmsPageId, Context $context): ?string
    {
        if ($cmsPageId === '') {
            return null;
        }

        $criteria = (new Criteria())
            ->addFilter(new EqualsFilter('cmsPageId', $cmsPageId))
            ->addFilter(new EqualsFilter('active', true))
            ->setLimit(1);

        return $this->categoryRepository->searchIds($criteria, $context)->firstId();
    }
}
