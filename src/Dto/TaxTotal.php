<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

/** إجمالي ضريبة واحدة على مستوى المستند كله (مش على السطر). */
final class TaxTotal
{
    public function __construct(
        public readonly string $taxType,
        public readonly float|int $amount,
    ) {
    }

    public function toArray(): array
    {
        return [
            'taxType' => $this->taxType,
            'amount' => $this->amount,
        ];
    }
}
