<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Feature;

use Illuminate\Support\Facades\Http;
use QemaIt\EgyptianEInvoice\Dto\Document;
use QemaIt\EgyptianEInvoice\Dto\InvoiceLine;
use QemaIt\EgyptianEInvoice\Dto\Issuer;
use QemaIt\EgyptianEInvoice\Dto\Receiver;
use QemaIt\EgyptianEInvoice\Dto\TaxTotal;
use QemaIt\EgyptianEInvoice\Exceptions\SigningException;
use QemaIt\EgyptianEInvoice\Exceptions\SubmissionException;
use QemaIt\EgyptianEInvoice\Tests\Fixtures\FakeSigner;
use QemaIt\EgyptianEInvoice\Tests\TestCase;

final class SubmitDocumentTest extends TestCase
{
    private function invoice(): Document
    {
        return new Document(
            issuer: new Issuer('674859545', 'شركة قمة'),
            receiver: new Receiver('313717919', 'عميل'),
            documentType: 'I',
            documentTypeVersion: '1.0',
            dateTimeIssued: '2026-01-15T10:30:00Z',
            invoiceLines: [InvoiceLine::make('جهاز', 'EG-1', 'EGS', 'EA', 1, 100, [['taxType' => 'T1', 'rate' => 14]])],
            totalSalesAmount: 100,
            netAmount: 100,
            totalAmount: 114,
            taxTotals: [new TaxTotal('T1', 14)],
        );
    }

    private function fakeApi(): void
    {
        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
            'api.preprod.invoicing.eta.gov.eg/api/v1/documentsubmissions' => Http::response([
                'submissionId' => 'SUB-1',
                'acceptedDocuments' => [['uuid' => 'uuid-1', 'longId' => 'long-1']],
                'rejectedDocuments' => [],
            ], 202),
        ]);
    }

    public function test_بيبعت_المستند_بالشكل_الصح(): void
    {
        $this->fakeApi();

        $result = $this->eta()->submitDocument($this->invoice(), new FakeSigner());

        $this->assertTrue($result->fullyAccepted());
        $this->assertSame('SUB-1', $result->submissionId);
        $this->assertSame(1, $result->acceptedCount());

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://api.preprod.invoicing.eta.gov.eg/api/v1/documentsubmissions'
                && $request->hasHeader('Authorization', 'Bearer fake-access-token')
                && $request['documentCount'] === 1
                && $request['documents'][0]['documentType'] === 'I'
                && $request['documents'][0]['signatures'][0]['value'] === 'fake-signature-value';
        });
    }

    public function test_مستند_مش_موقّع_بيترفض_قبل_ما_يتبعت(): void
    {
        $this->fakeApi();

        $this->expectException(SigningException::class);

        $this->eta()->submitDocument($this->invoice());
    }

    public function test_مفيش_مستندات_بيترفض_محليا(): void
    {
        $this->expectException(SubmissionException::class);

        $this->eta()->submitDocuments([]);
    }

    public function test_بيوضح_سبب_الرفض(): void
    {
        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
            'api.preprod.invoicing.eta.gov.eg/api/v1/documentsubmissions' => Http::response([
                'submissionId' => 'SUB-2',
                'acceptedDocuments' => [],
                'rejectedDocuments' => [
                    ['internalID' => 'INV-1', 'error' => ['message' => 'Invalid signature']],
                ],
            ], 202),
        ]);

        $result = $this->eta()->submitDocument($this->invoice(), new FakeSigner());

        $this->assertTrue($result->hasRejections());
        $this->assertFalse($result->fullyAccepted());
        $this->assertSame('Invalid signature', $result->firstRejectionReason());
    }
}
