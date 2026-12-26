<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QemaIt\EgyptianEInvoice\Dto\Discount;
use QemaIt\EgyptianEInvoice\Dto\InvoiceLine;
use QemaIt\EgyptianEInvoice\Enums\ItemType;

final class InvoiceLineTest extends TestCase
{
    public function test_بيحسب_الاجماليات_والضريبة(): void
    {
        $line = InvoiceLine::make(
            description: 'جهاز',
            itemCode: 'EG-113317713-123456',
            itemType: ItemType::Egs,
            unitType: 'EA',
            quantity: 2,
            unitValue: 100,
            taxableItems: [
                ['taxType' => 'T1', 'subType' => 'V001', 'rate' => 14],
            ],
            discount: new Discount(amount: 20),
        );

        $this->assertSame(200.0, (float) $line->salesTotal);
        $this->assertSame(180.0, (float) $line->netTotal);
        $this->assertSame(25.2, (float) $line->taxesTotal());
        $this->assertSame(205.2, (float) $line->total);
    }

    public function test_الشكل_النهائي_زي_ما_API_مستني(): void
    {
        $line = InvoiceLine::make(
            description: 'جهاز',
            itemCode: 'EG-1',
            itemType: ItemType::Egs,
            unitType: 'EA',
            quantity: 1,
            unitValue: 100,
            taxableItems: [['taxType' => 'T1', 'rate' => 14, 'subType' => 'V001']],
            internalCode: 'IC0',
        );

        $data = $line->toArray();

        $this->assertSame('EGS', $data['itemType']);
        $this->assertSame('EGP', $data['unitValue']['currencySold']);
        $this->assertSame(100, $data['unitValue']['amountEGP']);
        $this->assertSame('T1', $data['taxableItems'][0]['taxType']);
        $this->assertSame(14.0, $data['taxableItems'][0]['amount']);
        $this->assertSame('IC0', $data['internalCode']);
        $this->assertArrayNotHasKey('discount', $data);
    }

    public function test_بيحترم_المبلغ_الممرر_للضريبة(): void
    {
        $line = InvoiceLine::make(
            description: 'خدمة',
            itemCode: 'EG-2',
            itemType: 'EGS',
            unitType: 'EA',
            quantity: 1,
            unitValue: 100,
            taxableItems: [['taxType' => 'T1', 'rate' => 14, 'amount' => 14.5]],
        );

        $this->assertSame(14.5, (float) $line->taxableItems[0]->amount);
        $this->assertSame(114.5, (float) $line->total);
    }
}
