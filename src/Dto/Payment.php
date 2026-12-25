<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

/** بيانات البنك/الدفع، اختيارية. */
final class Payment
{
    public function __construct(
        public readonly ?string $bankName = null,
        public readonly ?string $bankAddress = null,
        public readonly ?string $bankAccountNo = null,
        public readonly ?string $bankAccountIBAN = null,
        public readonly ?string $swiftCode = null,
        public readonly ?string $terms = null,
    ) {
    }

    public function toArray(): array
    {
        return array_filter([
            'bankName' => $this->bankName,
            'bankAddress' => $this->bankAddress,
            'bankAccountNo' => $this->bankAccountNo,
            'bankAccountIBAN' => $this->bankAccountIBAN,
            'swiftCode' => $this->swiftCode,
            'terms' => $this->terms,
        ], static fn ($value) => $value !== null && $value !== '');
    }
}
