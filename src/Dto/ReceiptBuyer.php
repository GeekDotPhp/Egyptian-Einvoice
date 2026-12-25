<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

use QemaIt\EgyptianEInvoice\Enums\ReceiverType;

/** المشتري في الإيصال، اختياري في أغلب الإيصالات. */
final class ReceiptBuyer
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly ReceiverType|string $type = ReceiverType::Person,
        public readonly ?string $mobileNumber = null,
        public readonly ?string $paymentNumber = null,
    ) {
    }

    public function toArray(): array
    {
        return array_filter([
            'type' => $this->type instanceof ReceiverType ? $this->type->value : $this->type,
            'id' => $this->id,
            'name' => $this->name,
            'mobileNumber' => $this->mobileNumber,
            'paymentNumber' => $this->paymentNumber,
        ], static fn ($value) => $value !== null && $value !== '');
    }
}
