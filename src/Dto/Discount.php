<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

/** خصم على السطر: نسبة أو مبلغ، أو الاتنين مع بعض. */
final class Discount
{
    public function __construct(
        public readonly float|int|null $rate = null,
        public readonly float|int|null $amount = null,
    ) {
    }

    public function toArray(): array
    {
        return array_filter([
            'rate' => $this->rate,
            'amount' => $this->amount,
        ], static fn ($value) => $value !== null);
    }
}
