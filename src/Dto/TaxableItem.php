<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

/**
 * ضريبة على السطر: النوع (T1 مثلاً) والنسبة والمبلغ.
 *
 * لو بعت rate بس، السطر بيحسب amount لوحده.
 */
final class TaxableItem
{
    public function __construct(
        public readonly string $taxType,
        public readonly float|int|null $amount = null,
        public readonly ?string $subType = null,
        public readonly float|int|null $rate = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['taxType'],
            $data['amount'] ?? null,
            isset($data['subType']) ? (string) $data['subType'] : null,
            $data['rate'] ?? null,
        );
    }

    public function withAmount(float|int $amount): self
    {
        return new self($this->taxType, $amount, $this->subType, $this->rate);
    }

    public function toArray(): array
    {
        return array_filter([
            'taxType' => $this->taxType,
            'amount' => $this->amount,
            'subType' => $this->subType,
            'rate' => $this->rate,
        ], static fn ($value) => $value !== null);
    }
}
