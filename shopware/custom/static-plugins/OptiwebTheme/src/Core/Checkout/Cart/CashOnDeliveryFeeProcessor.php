<?php declare(strict_types=1);

namespace OptiwebTheme\Core\Checkout\Cart;

use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\CartBehavior;
use Shopware\Core\Checkout\Cart\CartProcessorInterface;
use Shopware\Core\Checkout\Cart\LineItem\CartDataCollection;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\LineItem\LineItemCollection;
use Shopware\Core\Checkout\Cart\Order\OrderConverter;
use Shopware\Core\Checkout\Cart\Price\QuantityPriceCalculator;
use Shopware\Core\Checkout\Cart\Price\Struct\QuantityPriceDefinition;
use Shopware\Core\Checkout\Cart\Tax\PercentageTaxRuleBuilder;
use Shopware\Core\Checkout\Payment\Cart\PaymentHandler\CashPayment;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Adds the cash on delivery fee (OptiwebTheme.config.cashOnDeliveryFee) while a cash on
 * delivery payment method is selected and the order is shipped: whoever picks it up in the
 * shop pays at the till, so there is no fee.
 *
 * The fee is a line item of its own, so it lands on the order, in the mails and on the
 * Minimax invoice (OptiwebSync's OrderExportSync looks for the same line item type). It is
 * rebuilt on every calculation and never taken over from the previous cart, so switching to
 * another payment method removes it.
 *
 * Runs last: promotions and the shipping price are calculated without the fee. VAT follows
 * the goods in the cart, like the "automatic" tax of the shipping methods.
 */
class CashOnDeliveryFeeProcessor implements CartProcessorInterface
{
    public const LINE_ITEM_TYPE = 'sivanka_cod_fee';

    /** Technical name of "Osebni prevzem (Šivanka Kranj)"; payment-method.html.twig checks it too. */
    public const PICKUP_SHIPPING_METHOD = 'sivanka_pickup';

    public const CONFIG_KEY = 'OptiwebTheme.config.cashOnDeliveryFee';

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly QuantityPriceCalculator $priceCalculator,
        private readonly PercentageTaxRuleBuilder $taxRuleBuilder,
    ) {
    }

    public function process(
        CartDataCollection $data,
        Cart $original,
        Cart $toCalculate,
        SalesChannelContext $context,
        CartBehavior $behavior,
    ): void {
        // An existing order being recalculated in the admin keeps exactly the fee it was placed
        // with: none is added to older orders, and one an editor removed stays removed.
        if ($original->hasExtension(OrderConverter::ORIGINAL_ID)) {
            foreach ($original->getLineItems()->filterType(self::LINE_ITEM_TYPE) as $fee) {
                $definition = $fee->getPriceDefinition();
                if ($definition instanceof QuantityPriceDefinition) {
                    $fee->setPrice($this->priceCalculator->calculate($definition, $context));
                }
                $fee->setShippingCostAware(false);
                $toCalculate->add($fee);
            }

            return;
        }

        $goods = $toCalculate->getLineItems();
        if ($goods->count() === 0
            || $context->getPaymentMethod()->getHandlerIdentifier() !== CashPayment::class
            || $context->getShippingMethod()->getTechnicalName() === self::PICKUP_SHIPPING_METHOD
        ) {
            return;
        }

        $amount = $this->systemConfigService->getFloat(self::CONFIG_KEY, $context->getSalesChannelId())
            * $context->getCurrency()->getFactor();
        if ($amount <= 0) {
            return;
        }

        $prices = $goods->getPrices();
        $definition = new QuantityPriceDefinition(
            $amount,
            $this->taxRuleBuilder->buildCollectionRules($prices->getCalculatedTaxes(), $prices->getTotalPriceAmount()),
            1,
        );

        $name = $context->getPaymentMethod()->getTranslation('name') ?? $context->getPaymentMethod()->getName();

        $fee = new LineItem(self::LINE_ITEM_TYPE, self::LINE_ITEM_TYPE);
        $fee->setLabel((string) $name)
            ->setGood(false)
            ->setRemovable(false)
            ->setStackable(false)
            ->setPriceDefinition($definition)
            ->setPrice($this->priceCalculator->calculate($definition, $context));
        $fee->setShippingCostAware(false);

        $toCalculate->add($fee);
    }

    /** The fee contained in these line items, 0.0 when there is none. */
    public static function feeIn(LineItemCollection $lineItems): float
    {
        return $lineItems->filterType(self::LINE_ITEM_TYPE)->getPrices()->getTotalPriceAmount();
    }
}
