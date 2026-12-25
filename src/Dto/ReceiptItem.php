<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

use QemaIt\EgyptianEInvoice\Enums\ItemType;

/**
 * سطر في الإيصال الإلكتروني.
 *
 * زي سطر الفاتورة بالظبط: make() بيحسب netSale و totalSale و total، ولو
 * عندك تقريب مختلف ابني بالـ constructor. خد بالك إن الخصم هنا بيتحول
 * لمصفوفة commercialDiscountData/itemDiscountData لأن ده شكل الإيصال.
 */
final class ReceiptItem
{
    /**
     * @param  array<int, TaxableItem>  $taxableItems
     * @param  array<int, array<string, mixed>>  $commercialDiscountData
     * @param  array<int, array<string, mixed>>  $itemDiscountData
     */
    public function __construct(
        public readonly string $description,
        public readonly string $itemCode,
        public readonly ItemType|string $itemType,
        public readonly string $unitType,
        public readonly float|int $quantity,
        public readonly float|int $unitPrice,
        public readonly float|int $netSale,
        public readonly float|int $totalSale,
        public readonly float|int $total,
        public readonly ?string $internalCode = null,
        public readonly array $taxableItems = [],
        public readonly array $commercialDiscountData = [],
        public readonly array $itemDiscountData = [],
        public readonly float|int|null $valueDifference = null,
    ) {
    }

    /**
     * @param  array<int, TaxableItem|array<string, mixed>>  $taxableItems
     */
    public static function make(
        string $description,
        string $itemCode,
        ItemType|string $itemType,
        string $unitType,
        float|int $quantity,
        float|int $unitPrice,
        array $taxableItems = [],
        float|int $commercialDiscount = 0,
        float|int $itemDiscount = 0,
        ?string $internalCode = null,
    ): self {
        $totalSale = round((float) $quantity * (float) $unitPrice, 2);
        $netSale = round($totalSale - (float) $commercialDiscount - (float) $itemDiscount, 2);

        $items = [];

        foreach ($taxableItems as $taxableItem) {
            $item = $taxableItem instanceof TaxableItem ? $taxableItem : TaxableItem::fromArray($taxableItem);

            if ($item->amount === null && $item->rate !== null) {
                $item = $item->withAmount(round($netSale * (float) $item->rate / 100, 2));
            }

            $items[] = $item;
        }

        $taxes = 0.0;

        foreach ($items as $item) {
            $taxes += (float) $item->amount;
        }

        return new self(
            $description,
            $itemCode,
            $itemType,
            $unitType,
            $quantity,
            $unitPrice,
            $netSale,
            $totalSale,
            round($netSale + $taxes, 2),
            $internalCode,
            $items,
            $commercialDiscount > 0 ? [['amount' => $commercialDiscount]] : [],
            $itemDiscount > 0 ? [['amount' => $itemDiscount]] : [],
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'internalCode' => $this->internalCode,
            'description' => $this->description,
            'itemType' => $this->itemType instanceof ItemType ? $this->itemType->value : $this->itemType,
            'itemCode' => $this->itemCode,
            'unitType' => $this->unitType,
            'quantity' => $this->quantity,
            'unitPrice' => $this->unitPrice,
            'netSale' => $this->netSale,
            'totalSale' => $this->totalSale,
            'total' => $this->total,
            'commercialDiscountData' => $this->commercialDiscountData,
            'itemDiscountData' => $this->itemDiscountData,
            'valueDifference' => $this->valueDifference,
            'taxableItems' => array_map(
                static fn (TaxableItem $item): array => $item->toArray(),
                $this->taxableItems
            ),
        ], static fn ($value) => $value !== null && $value !== '' && $value !== []);
    }
}
