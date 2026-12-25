<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

use QemaIt\EgyptianEInvoice\Enums\ItemType;

/**
 * سطر في الفاتورة.
 *
 * static make() بيحسب salesTotal و netTotal و total لوحده لأن دي 90% من
 * الحالات. لو نظامك بيقرّب بطريقة تانية (نص الجنية، خصم على مستوى الفاتورة،
 * إلخ) ابني السطر بالـ constructor ومرر الأرقام النهائية بنفسك. المصلحة
 * بتتحقق من الحساب، فأي فرق تقريب بيرجع لك رفض.
 */
final class InvoiceLine
{
    /**
     * @param  array<int, TaxableItem>  $taxableItems
     */
    public function __construct(
        public readonly string $description,
        public readonly string $itemCode,
        public readonly ItemType|string $itemType,
        public readonly string $unitType,
        public readonly float|int $quantity,
        public readonly float|int $salesTotal,
        public readonly float|int $netTotal,
        public readonly float|int $total,
        public readonly float|int|null $unitValue = null,
        public readonly ?string $currency = null,
        public readonly array $taxableItems = [],
        public readonly ?Discount $discount = null,
        public readonly float|int|null $itemsDiscount = null,
        public readonly float|int|null $valueDifference = null,
        public readonly float|int|null $totalTaxableFees = null,
        public readonly ?string $internalCode = null,
    ) {
    }

    /**
     * لو الضريبة جاية بنسبة بس، بنحسب مبلغها من صافي السطر.
     * لو جاية بمبلغ جاهز، بنسيب المبلغ زي ما هو ومش بنلمسه.
     */
    public static function make(
        string $description,
        string $itemCode,
        ItemType|string $itemType,
        string $unitType,
        float|int $quantity,
        float|int $unitValue,
        array $taxableItems = [],
        ?Discount $discount = null,
        string $currency = 'EGP',
        ?string $internalCode = null,
        float|int $itemsDiscount = 0,
        float|int $valueDifference = 0,
        float|int $totalTaxableFees = 0,
    ): self {
        $salesTotal = round((float) $quantity * (float) $unitValue, 2);
        $discountAmount = (float) ($discount?->amount ?? 0);
        $netTotal = round($salesTotal - $discountAmount - (float) $itemsDiscount, 2);

        $items = [];

        foreach ($taxableItems as $taxableItem) {
            $item = $taxableItem instanceof TaxableItem ? $taxableItem : TaxableItem::fromArray($taxableItem);

            if ($item->amount === null && $item->rate !== null) {
                $item = $item->withAmount(round($netTotal * (float) $item->rate / 100, 2));
            }

            $items[] = $item;
        }

        $taxesTotal = 0.0;

        foreach ($items as $item) {
            $taxesTotal += (float) $item->amount;
        }

        $total = round($netTotal + $taxesTotal + (float) $totalTaxableFees, 2);

        return new self(
            $description,
            $itemCode,
            $itemType,
            $unitType,
            $quantity,
            $salesTotal,
            $netTotal,
            $total,
            $unitValue,
            $currency,
            $items,
            $discount,
            $itemsDiscount,
            $valueDifference,
            $totalTaxableFees,
            $internalCode,
        );
    }

    public function taxesTotal(): float
    {
        $total = 0.0;

        foreach ($this->taxableItems as $item) {
            $total += (float) $item->amount;
        }

        return round($total, 2);
    }

    public function toArray(): array
    {
        $data = [
            'description' => $this->description,
            'itemType' => $this->itemType instanceof ItemType ? $this->itemType->value : $this->itemType,
            'itemCode' => $this->itemCode,
            'unitType' => $this->unitType,
            'quantity' => $this->quantity,
            'internalCode' => $this->internalCode,
            'salesTotal' => $this->salesTotal,
            'total' => $this->total,
            'valueDifference' => $this->valueDifference,
            'totalTaxableFees' => $this->totalTaxableFees,
            'netTotal' => $this->netTotal,
            'itemsDiscount' => $this->itemsDiscount,
            // unitValue في الـ API كائن فيه العملة، مش رقم
            'unitValue' => $this->unitValue === null ? null : array_filter([
                'currencySold' => $this->currency ?? 'EGP',
                'amountEGP' => $this->unitValue,
            ], static fn ($value) => $value !== null),
            'discount' => $this->discount?->toArray(),
            'taxableItems' => array_map(
                static fn (TaxableItem $item): array => $item->toArray(),
                $this->taxableItems
            ),
        ];

        return array_filter($data, static fn ($value) => $value !== null && $value !== '');
    }
}
