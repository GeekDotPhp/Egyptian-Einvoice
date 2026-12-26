<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use QemaIt\EgyptianEInvoice\Dto\Address;
use QemaIt\EgyptianEInvoice\Dto\Receipt;
use QemaIt\EgyptianEInvoice\Dto\ReceiptHeader;
use QemaIt\EgyptianEInvoice\Dto\ReceiptItem;
use QemaIt\EgyptianEInvoice\Dto\ReceiptSeller;
use QemaIt\EgyptianEInvoice\Dto\TaxTotal;
use QemaIt\EgyptianEInvoice\Enums\ItemType;
use QemaIt\EgyptianEInvoice\Enums\ReceiptType;
use QemaIt\EgyptianEInvoice\Exceptions\InvalidDocumentException;

final class ReceiptTest extends TestCase
{
    private function receipt(): Receipt
    {
        return new Receipt(
            header: new ReceiptHeader(
                dateTimeIssued: new DateTimeImmutable('2026-02-01 08:00:00', new \DateTimeZone('UTC')),
                receiptNumber: '1',
                uuid: '5f0c1c2e-0000-0000-0000-000000000001',
            ),
            receiptType: ReceiptType::Sale,
            typeVersion: '1.2',
            seller: new ReceiptSeller('674859545', 'شركة قمة', '0', new Address(governate: 'القاهرة')),
            itemData: [
                ReceiptItem::make('ساندوتش', '037000401629', ItemType::Gs1, 'EA', 2, 50, [['taxType' => 'T1', 'rate' => 14, 'subType' => 'V009']]),
            ],
            totalSales: 100,
            netAmount: 100,
            totalAmount: 114,
            paymentMethod: 'C',
            taxTotals: [new TaxTotal('T1', 14)],
        );
    }

    public function test_شكل_الايصال(): void
    {
        $data = $this->receipt()->toArray();

        $this->assertSame('S', $data['documentType']['receiptType']);
        $this->assertSame('1.2', $data['documentType']['typeVersion']);
        $this->assertSame('2026-02-01T08:00:00Z', $data['header']['dateTimeIssued']);
        $this->assertSame('GS1', $data['itemData'][0]['itemType']);
        $this->assertSame(114.0, $data['itemData'][0]['total']);
        $this->assertSame('C', $data['paymentMethod']);
        $this->assertArrayNotHasKey('buyer', $data);
    }

    public function test_رقم_الايصال_مطلوب(): void
    {
        $this->expectException(InvalidDocumentException::class);

        (new Receipt(
            header: new ReceiptHeader('2026-02-01T08:00:00Z', '', 'uuid'),
            receiptType: 'S',
            typeVersion: '1.2',
            seller: new ReceiptSeller('1', 'شركة', '0', new Address()),
            itemData: [ReceiptItem::make('x', 'y', 'EGS', 'EA', 1, 1)],
            totalAmount: 1,
        ))->toArray();
    }
}
