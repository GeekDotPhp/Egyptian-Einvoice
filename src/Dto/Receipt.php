<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

use QemaIt\EgyptianEInvoice\Enums\ReceiptType;
use QemaIt\EgyptianEInvoice\Exceptions\InvalidDocumentException;

/**
 * الإيصال الإلكتروني (بيع أو مرتجع).
 *
 * الفرق عن الفاتورة إن رقم الإيصال والـ uuid بيتولدوا عندك انت قبل الإرسال،
 * والمصلحة بتستخدمهم كمرجع، فمن غيرهم الإيصال مالوش معنى.
 */
final class Receipt
{
    /**
     * @param  array<int, ReceiptItem>  $itemData
     * @param  array<int, TaxTotal>  $taxTotals
     * @param  array<int, array<string, mixed>>  $extraReceiptDiscountData
     */
    public function __construct(
        public readonly ReceiptHeader $header,
        public readonly ReceiptType|string $receiptType,
        public readonly string $typeVersion,
        public readonly ReceiptSeller $seller,
        public readonly array $itemData = [],
        public readonly float|int|null $totalSales = null,
        public readonly float|int|null $netAmount = null,
        public readonly float|int|null $totalAmount = null,
        public readonly float|int|null $totalCommercialDiscount = null,
        public readonly float|int|null $totalItemsDiscount = null,
        public readonly float|int|null $feesAmount = null,
        public readonly ?string $paymentMethod = null,
        public readonly float|int|null $adjustment = null,
        public readonly ?ReceiptBuyer $buyer = null,
        public readonly array $taxTotals = [],
        public readonly array $extraReceiptDiscountData = [],
        public readonly ?array $contractor = null,
        public readonly ?array $beneficiary = null,
    ) {
    }

    public function validate(): void
    {
        if (trim($this->header->receiptNumber) === '') {
            throw InvalidDocumentException::missingField('header.receiptNumber');
        }

        if (trim($this->header->uuid) === '') {
            throw InvalidDocumentException::missingField('header.uuid');
        }

        if ($this->itemData === []) {
            throw InvalidDocumentException::emptyList('itemData');
        }

        if ($this->totalAmount === null) {
            throw InvalidDocumentException::missingField('totalAmount');
        }
    }

    public function toArray(): array
    {
        $this->validate();

        $data = [
            'header' => $this->header->toArray(),
            'documentType' => [
                'receiptType' => $this->receiptType instanceof ReceiptType ? $this->receiptType->value : $this->receiptType,
                'typeVersion' => $this->typeVersion,
            ],
            'seller' => $this->seller->toArray(),
            'buyer' => $this->buyer?->toArray(),
            'itemData' => array_map(
                static fn (ReceiptItem $item): array => $item->toArray(),
                $this->itemData
            ),
            'totalSales' => $this->totalSales,
            'totalCommercialDiscount' => $this->totalCommercialDiscount,
            'totalItemsDiscount' => $this->totalItemsDiscount,
            'extraReceiptDiscountData' => $this->extraReceiptDiscountData,
            'netAmount' => $this->netAmount,
            'feesAmount' => $this->feesAmount,
            'totalAmount' => $this->totalAmount,
            'taxTotals' => array_map(
                static fn (TaxTotal $tax): array => $tax->toArray(),
                $this->taxTotals
            ),
            'paymentMethod' => $this->paymentMethod,
            'adjustment' => $this->adjustment,
            'contractor' => $this->contractor,
            'beneficiary' => $this->beneficiary,
        ];

        return array_filter(
            $data,
            static fn ($value) => $value !== null && $value !== '' && $value !== []
        );
    }
}
