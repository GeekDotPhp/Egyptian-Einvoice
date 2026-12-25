<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

/**
 * البائع في الإيصال: الرقم الضريبي والفرع والسيريال بتاع الماكينة.
 * السيريال مهم لو عندك أكتر من POS على نفس الفرع.
 */
final class ReceiptSeller
{
    public function __construct(
        public readonly string $rin,
        public readonly string $companyTradeName,
        public readonly string $branchCode,
        public readonly Address $branchAddress,
        public readonly ?string $deviceSerialNumber = null,
        public readonly ?string $syndicateLicenseNumber = null,
        public readonly ?string $activityCode = null,
    ) {
    }

    public function toArray(): array
    {
        return array_filter([
            'rin' => $this->rin,
            'companyTradeName' => $this->companyTradeName,
            'branchCode' => $this->branchCode,
            'branchAddress' => $this->branchAddress->toArray(),
            'deviceSerialNumber' => $this->deviceSerialNumber,
            'syndicateLicenseNumber' => $this->syndicateLicenseNumber,
            'activityCode' => $this->activityCode,
        ], static fn ($value) => $value !== null && $value !== '');
    }
}
