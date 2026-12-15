<?php declare(strict_types=1);

namespace OptiwebProductEnquiry\Core\Content\ProductEnquiry;

use OptiwebProductEnquiry\Core\Content\ProductEnquiryLine\ProductEnquiryLineCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class ProductEnquiryEntity extends Entity
{
    use EntityIdTrait;

    public const TYPE_PRODUCT = 'product';
    public const TYPE_WITHDRAWAL = 'withdrawal';

    protected string $type = self::TYPE_PRODUCT;
    protected ?string $orderNumber = null;
    protected string $salesChannelId;
    protected string $firstName;
    protected string $lastName;
    protected string $email;
    protected ?string $phone = null;
    protected ?string $productId = null;
    protected ?string $productName = null;
    protected ?string $productNumber = null;
    protected ?string $productOption = null;
    protected int $quantity;
    protected int $productCount = 1;
    protected ?string $message = null;
    protected ?ProductEnquiryLineCollection $lines = null;
    // Kept as the raw string: the DAL hydrator assigns properties directly, and a
    // string into an enum-typed property throws, which assign() swallows, leaving
    // status unset and missing from every API response
    protected string $status;

    public function getType(): string { return $this->type; }
    public function setType(string $type): void { $this->type = $type; }

    public function getOrderNumber(): ?string { return $this->orderNumber; }
    public function setOrderNumber(?string $orderNumber): void { $this->orderNumber = $orderNumber; }

    public function getSalesChannelId(): string { return $this->salesChannelId; }
    public function setSalesChannelId(string $salesChannelId): void { $this->salesChannelId = $salesChannelId; }

    public function getFirstName(): string { return $this->firstName; }
    public function setFirstName(string $firstName): void { $this->firstName = $firstName; }

    public function getLastName(): string { return $this->lastName; }
    public function setLastName(string $lastName): void { $this->lastName = $lastName; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email = $email; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }

    public function getProductId(): ?string { return $this->productId; }
    public function setProductId(?string $productId): void { $this->productId = $productId; }

    public function getProductName(): ?string { return $this->productName; }
    public function setProductName(?string $productName): void { $this->productName = $productName; }

    public function getProductNumber(): ?string { return $this->productNumber; }
    public function setProductNumber(?string $productNumber): void { $this->productNumber = $productNumber; }

    public function getProductOption(): ?string { return $this->productOption; }
    public function setProductOption(?string $productOption): void { $this->productOption = $productOption; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $quantity): void { $this->quantity = $quantity; }
    public function getProductCount(): int { return $this->productCount; }
    public function setProductCount(int $productCount): void { $this->productCount = $productCount; }
    public function getLines(): ?ProductEnquiryLineCollection { return $this->lines; }
    public function setLines(?ProductEnquiryLineCollection $lines): void { $this->lines = $lines; }

    public function getMessage(): ?string { return $this->message; }
    public function setMessage(?string $message): void { $this->message = $message; }

    public function getStatus(): ProductEnquiryStatus { return ProductEnquiryStatus::from($this->status); }

    public function setStatus(string|ProductEnquiryStatus $status): void
    {
        $this->status = $status instanceof ProductEnquiryStatus ? $status->value : ProductEnquiryStatus::from($status)->value;
    }
}
