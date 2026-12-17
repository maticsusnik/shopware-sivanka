<?php declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use OptiwebTheme\Core\Checkout\Cart\CashOnDeliveryFeeProcessor;
use OptiwebTheme\Core\Checkout\Cart\MinimumOrderValueValidator;
use OptiwebTheme\Core\Checkout\UpnQr\UpnQrService;
use OptiwebTheme\Core\Content\Cms\CmsLink;
use OptiwebTheme\Core\Content\Cms\DataResolvers\BannersResolver;
use OptiwebTheme\Core\Content\Cms\DataResolvers\CatalogsResolver;
use OptiwebTheme\Core\Content\Cms\DataResolvers\CategoryNavigationResolver;
use OptiwebTheme\Core\Content\Cms\DataResolvers\CategoryReadMoreResolver;
use OptiwebTheme\Controller\Api\VariantBuilderController;
use OptiwebTheme\Core\Content\Cms\DataResolvers\CategorySliderResolver;
use OptiwebTheme\Core\Content\Product\VariantBuilder\VariantBuilder;
use OptiwebTheme\Core\Content\Product\VariantBuilder\VariantSplitter;
use OptiwebTheme\Core\Content\Cms\DataResolvers\ImageTabsResolver;
use OptiwebTheme\Core\Content\Cms\DataResolvers\MainSliderResolver;
use OptiwebTheme\Core\Content\Cms\DataResolvers\ProductSliderResolver;
use OptiwebTheme\Core\Content\Cms\DataResolvers\SivankaHeroResolver;
use OptiwebTheme\Core\Content\Cms\DataResolvers\SivankaNavigationResolver;
use OptiwebTheme\Core\Content\Cms\DataResolvers\SivankaPromoCardResolver;
use OptiwebTheme\Core\Content\Cms\DataResolvers\SivankaServiceCardResolver;
use OptiwebTheme\Core\Content\Product\SalesChannel\CrossSelling\FallbackCrossSellingRoute;
use OptiwebTheme\Services\ShippingMethodRouteDecorator;
use OptiwebTheme\Storefront\Subscriber\CartLineItemAddedEvent;
use OptiwebTheme\Storefront\Subscriber\CheckoutFinishPageSubscriber;
use OptiwebTheme\Storefront\Subscriber\HeaderMenuSubscriber;
use OptiwebTheme\Storefront\Subscriber\NoParentProductsSubscriber;
use OptiwebTheme\Storefront\Subscriber\ProductAvailabilitySubscriber;
use OptiwebTheme\Storefront\Subscriber\UpnQrMailSubscriber;
use OptiwebTheme\Storefront\Twig\GlobalTwigVariables;
use OptiwebTheme\Storefront\Twig\JsonDecodeExtension;
use OptiwebTheme\Storefront\Twig\LegalPageExtension;
use Shopware\Core\Checkout\Cart\Delivery\DeliveryCalculator;
use Shopware\Core\Checkout\Cart\Price\QuantityPriceCalculator;
use Shopware\Core\Checkout\Cart\SalesChannel\CartService;
use Shopware\Core\Checkout\Cart\Tax\PercentageTaxRuleBuilder;
use Shopware\Core\Checkout\Shipping\SalesChannel\ShippingMethodRoute;
use Shopware\Core\Content\Category\Service\NavigationLoader;
use Shopware\Core\Content\Media\Core\Application\AbstractMediaUrlGenerator;
use Shopware\Core\Content\Product\SalesChannel\CrossSelling\ProductCrossSellingRoute;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Shopware\Core\Framework\Rule\RuleIdMatcher;
use Shopware\Core\Framework\Util\HtmlSanitizer;
use Shopware\Core\System\Currency\CurrencyFormatter;
use Shopware\Core\System\SystemConfig\SystemConfigService;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set(CmsLink::class)
        ->args([service(SeoUrlPlaceholderHandlerInterface::class)]);

    // CMS data resolvers
    $services->set(MainSliderResolver::class)
        ->tag('shopware.cms.data_resolver');

    $services->set(ImageTabsResolver::class)
        ->tag('shopware.cms.data_resolver');

    $services->set(CatalogsResolver::class)
        ->tag('shopware.cms.data_resolver');

    $services->set(BannersResolver::class)
        ->tag('shopware.cms.data_resolver');

    // "Make variants" / "Split variants" in the admin product list
    $services->set(VariantBuilder::class)
        ->args([service('product.repository'), service('property_group.repository')]);

    $services->set(VariantSplitter::class)
        ->args([service('product.repository'), service('product_option.repository'), service(\Doctrine\DBAL\Connection::class)]);

    $services->set(VariantBuilderController::class)
        ->args([service(VariantBuilder::class), service(VariantSplitter::class)])
        ->public()
        ->tag('controller.service_arguments');

    $services->set(ProductSliderResolver::class)
        ->args([service('sales_channel.product.repository')])
        ->tag('shopware.cms.data_resolver');

    $services->set(CategorySliderResolver::class)
        ->args([service(AbstractMediaUrlGenerator::class)])
        ->tag('shopware.cms.data_resolver');

    $services->set(CategoryReadMoreResolver::class)
        ->args([service(HtmlSanitizer::class)])
        ->tag('shopware.cms.data_resolver');

    $services->set(CategoryNavigationResolver::class)
        ->args([
            service(NavigationLoader::class),
            service('sales_channel.category.repository'),
        ])
        ->tag('shopware.cms.data_resolver');

    $services->set(SivankaNavigationResolver::class)
        ->tag('shopware.cms.data_resolver');

    $services->set(SivankaHeroResolver::class)
        ->args([service(CmsLink::class)])
        ->tag('shopware.cms.data_resolver');

    $services->set(SivankaServiceCardResolver::class)
        ->tag('shopware.cms.data_resolver');

    $services->set(SivankaPromoCardResolver::class)
        ->tag('shopware.cms.data_resolver');

    // Subscribers
    $services->set(HeaderMenuSubscriber::class)
        ->args([service(NavigationLoader::class)])
        ->tag('kernel.event_subscriber');

    $services->set(CartLineItemAddedEvent::class)
        ->args([service(SystemConfigService::class)])
        ->tag('kernel.event_subscriber');

    $services->set(NoParentProductsSubscriber::class)
        ->tag('kernel.event_subscriber');

    $services->set(ProductAvailabilitySubscriber::class)
        ->args([service('category.repository'), service(SystemConfigService::class)])
        ->tag('kernel.event_subscriber');

    // Cart
    $services->set(MinimumOrderValueValidator::class)
        ->args([
            service(SystemConfigService::class),
            service(CurrencyFormatter::class),
        ])
        ->tag('shopware.cart.validator');

    // After everything else (core's last one, promotion on delivery, is -5100)
    $services->set(CashOnDeliveryFeeProcessor::class)
        ->args([
            service(SystemConfigService::class),
            service(QuantityPriceCalculator::class),
            service(PercentageTaxRuleBuilder::class),
        ])
        ->tag('shopware.cart.processor', ['priority' => -6000]);

    // UPN QR for bank transfer ("Predračun"): thank-you page + order confirmation mail
    $services->set(UpnQrService::class)
        ->args([service(SystemConfigService::class), service('logger')]);

    $services->set(CheckoutFinishPageSubscriber::class)
        ->args([service(UpnQrService::class)])
        ->tag('kernel.event_subscriber');

    $services->set(UpnQrMailSubscriber::class)
        ->args([service(UpnQrService::class), service(\Doctrine\DBAL\Connection::class)])
        ->tag('kernel.event_subscriber');

    // Twig
    $services->set(GlobalTwigVariables::class)
        ->private()
        ->args([
            service('request_stack'),
            service(SystemConfigService::class),
        ])
        ->tag('twig.extension');

    $services->set(JsonDecodeExtension::class)
        ->tag('twig.extension');

    $services->set(LegalPageExtension::class)
        ->args([service(\Doctrine\DBAL\Connection::class)])
        ->tag('twig.extension');

    // Decorators
    $services->set(FallbackCrossSellingRoute::class)
        ->decorate(ProductCrossSellingRoute::class)
        ->args([
            service(FallbackCrossSellingRoute::class . '.inner'),
            service('sales_channel.product.repository'),
            'Sorodni izdelki',
        ]);

    $services->set(ShippingMethodRouteDecorator::class)
        ->decorate(ShippingMethodRoute::class)
        ->args([
            service(ShippingMethodRouteDecorator::class . '.inner'),
            service(CartService::class),
            service(DeliveryCalculator::class),
            service(RuleIdMatcher::class),
        ]);
};
