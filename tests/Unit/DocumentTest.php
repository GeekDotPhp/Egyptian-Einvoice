<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use QemaIt\EgyptianEInvoice\Dto\Address;
use QemaIt\EgyptianEInvoice\Dto\Document;
use QemaIt\EgyptianEInvoice\Dto\InvoiceLine;
use QemaIt\EgyptianEInvoice\Dto\Issuer;
use QemaIt\EgyptianEInvoice\Dto\Receiver;
use QemaIt\EgyptianEInvoice\Dto\TaxTotal;
use QemaIt\EgyptianEInvoice\Enums\DocumentType;
use QemaIt\EgyptianEInvoice\Enums\ItemType;
use QemaIt\EgyptianEInvoice\Exceptions\InvalidDocumentException;

final class DocumentTest extends TestCase
{
    private function invoice(): Document
    {
        return new Document(
            issuer: new Issuer('674859545', 'شركة قمة', new Address(governate: 'القاهرة', regionCity: 'مدينة نصر'), 'B'),
            receiver: new Receiver('313717919', 'عميل', new Address(governate: 'الجيزة', regionCity: 'الدقي'), 'P'),
            documentType: DocumentType::Invoice,
            documentTypeVersion: '1.0',
            dateTimeIssued: new DateTimeImmutable('2026-01-15 10:30:00', new \DateTimeZone('UTC')),
            invoiceLines: [
                InvoiceLine::make('جهاز', 'EG-1', ItemType::Egs, 'EA', 1, 100, [['taxType' => 'T1', 'rate' => 14, 'subType' => 'V001']]),
            ],
            totalSalesAmount: 100,
            netAmount: 100,
            totalAmount: 114,
            taxTotals: [new TaxTotal('T1', 14)],
            internalID: 'INV-1',
        );
    }

    public function test_الشكل_النهائي_فيه_الحقول_المطلوبة(): void
    {
        $data = $this->invoice()->toArray();

        $this->assertSame('I', $data['documentType']);
        $this->assertSame('2026-01-15T10:30:00Z', $data['dateTimeIssued']);
        $this->assertSame('674859545', $data['issuer']['id']);
        $this->assertSame('B', $data['issuer']['type']);
        $this->assertSame('P', $data['receiver']['type']);
        $this->assertSame('EG', $data['issuer']['address']['country']);
        $this->assertCount(1, $data['invoiceLines']);
        $this->assertSame([['taxType' => 'T1', 'amount' => 14]], $data['taxTotals']);
        $this->assertSame('INV-1', $data['internalID']);
        $this->assertArrayNotHasKey('signatures', $data);
        $this->assertArrayNotHasKey('payment', $data);
    }

    public function test_مستند_من_غير_سطور_بيترفض(): void
    {
        $this->expectException(InvalidDocumentException::class);

        (new Document(
            issuer: new Issuer('1', 'شركة'),
            receiver: new Receiver('2', 'عميل'),
            documentType: 'I',
            documentTypeVersion: '1.0',
            dateTimeIssued: '2026-01-15T10:30:00Z',
            totalSalesAmount: 0,
            netAmount: 0,
            totalAmount: 0,
        ))->toArray();
    }

    public function test_الاجماليات_مطلوبة(): void
    {
        $this->expectException(InvalidDocumentException::class);
        $this->expectExceptionMessage('totalAmount');

        (new Document(
            issuer: new Issuer('1', 'شركة'),
            receiver: new Receiver('2', 'عميل'),
            documentType: 'I',
            documentTypeVersion: '1.0',
            dateTimeIssued: '2026-01-15T10:30:00Z',
            invoiceLines: [InvoiceLine::make('x', 'EG-1', 'EGS', 'EA', 1, 10)],
            totalSalesAmount: 10,
            netAmount: 10,
        ))->toArray();
    }

    public function test_التوقيع_بيتضاف_والحالة_بتتغير(): void
    {
        $document = $this->invoice();

        $this->assertFalse($document->isSigned());

        $signed = $document->withSignature(['signatureType' => 'I', 'value' => 'sig']);

        $this->assertTrue($signed->isSigned());
        $this->assertFalse($document->isSigned(), 'المستند الأصلي ميتغيرش');
        $this->assertSame([['signatureType' => 'I', 'value' => 'sig']], $signed->toArray()['signatures']);
    }
}
