<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

use DateTimeInterface;

/**
 * رأس الإيصال: الرقم والتاريخ والعملة.
 *
 * receiptNumber و uuid بيتولدوا عندك انت قبل الإرسال، والمصلحة بتستخدمهم
 * كمرجع بعد كده، فمينفعش يتكرروا.
 */
final class ReceiptHeader
{
    public function __construct(
        public readonly DateTimeInterface|string $dateTimeIssued,
        public readonly string $receiptNumber,
        public readonly string $uuid,
        public readonly string $currency = 'EGP',
        public readonly ?string $previousUUID = null,
        public readonly ?string $referenceOldUUID = null,
        public readonly float|int|null $exchangeRate = null,
        public readonly ?string $sOrderNameCode = null,
        public readonly ?string $orderdeliveryMode = null,
        public readonly float|int|null $grossWeight = null,
        public readonly float|int|null $netWeight = null,
    ) {
    }

    public function toArray(): array
    {
        return array_filter([
            'dateTimeIssued' => $this->dateTimeIssued instanceof DateTimeInterface
                ? $this->dateTimeIssued->format('Y-m-d\TH:i:s\Z')
                : $this->dateTimeIssued,
            'receiptNumber' => $this->receiptNumber,
            'uuid' => $this->uuid,
            'previousUUID' => $this->previousUUID,
            'referenceOldUUID' => $this->referenceOldUUID,
            'currency' => $this->currency,
            'exchangeRate' => $this->exchangeRate,
            'sOrderNameCode' => $this->sOrderNameCode,
            'orderdeliveryMode' => $this->orderdeliveryMode,
            'grossWeight' => $this->grossWeight,
            'netWeight' => $this->netWeight,
        ], static fn ($value) => $value !== null && $value !== '');
    }
}
