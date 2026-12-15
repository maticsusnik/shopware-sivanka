<?php declare(strict_types=1);

namespace OptiwebProductEnquiry\Subscriber;

use OptiwebProductEnquiry\Core\Content\ProductEnquiry\ProductEnquiryEntity;
use OptiwebProductEnquiry\Core\Content\ProductEnquiry\ProductEnquiryStatus;
use Psr\Log\LoggerInterface;
use Shopware\Core\Content\RevocationRequest\Event\RevocationRequestEvent;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Copies every submission of Shopware's own withdrawal form ("Odstop od pogodbe", the CMS
 * form type `revocationRequest`) into the enquiry list, so the shop handles it in the
 * same place as the product enquiries.
 *
 * Core still owns the form: validation, captcha, rate limiting and both mails (flow
 * "Online revocation request sent"). A failure here must therefore never break the
 * customer's submission; it is logged instead.
 */
class WithdrawalSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EntityRepository $productEnquiryRepository,
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            RevocationRequestEvent::EVENT_NAME => 'onWithdrawal',
        ];
    }

    public function onWithdrawal(RevocationRequestEvent $event): void
    {
        $data = $event->getRevocationRequestFormData();

        try {
            $this->productEnquiryRepository->create([[
                'type'           => ProductEnquiryEntity::TYPE_WITHDRAWAL,
                'salesChannelId' => $event->getSalesChannelId(),
                // The names are optional in the form unless the shop requires them.
                'firstName'      => $this->text($data, 'firstName') ?? '-',
                'lastName'       => $this->text($data, 'lastName') ?? '-',
                'email'          => $this->text($data, 'email'),
                'orderNumber'    => $this->text($data, 'contractNumber'),
                'message'        => $this->text($data, 'comment', null),
                'quantity'       => 0,
                'productCount'   => 0,
                'status'         => ProductEnquiryStatus::New->value,
            ]], $event->getContext());
        } catch (\Throwable $e) {
            $this->logger->error('Contract withdrawal could not be added to the enquiry list: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
        }
    }

    /**
     * @param array<int|string, mixed> $data
     */
    private function text(array $data, string $field, ?int $maxLength = 255): ?string
    {
        $value = $data[$field] ?? null;
        if (!\is_scalar($value) || trim((string) $value) === '') {
            return null;
        }

        $value = trim((string) $value);

        return $maxLength === null ? $value : mb_substr($value, 0, $maxLength);
    }
}
