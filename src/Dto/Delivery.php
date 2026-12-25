<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

use DateTimeInterface;

/** بيانات الشحن/التسليم، اختيارية. */
final class Delivery
{
    public function __construct(
        public readonly ?string $approach = null,
        public readonly ?string $packaging = null,
        public readonly DateTimeInterface|string|null $dateValidity = null,
        public readonly ?string $exportPort = null,
        public readonly float|int|null $grossWeight = null,
        public readonly float|int|null $netWeight = null,
        public readonly ?string $terms = null,
    ) {
    }

    public function toArray(): array
    {
        $dateValidity = $this->dateValidity instanceof DateTimeInterface
            ? $this->dateValidity->format('Y-m-d\TH:i:s\Z')
            : $this->dateValidity;

        return array_filter([
            'approach' => $this->approach,
            'packaging' => $this->packaging,
            'dateValidity' => $dateValidity,
            'exportPort' => $this->exportPort,
            'grossWeight' => $this->grossWeight,
            'netWeight' => $this->netWeight,
            'terms' => $this->terms,
        ], static fn ($value) => $value !== null && $value !== '');
    }
}
