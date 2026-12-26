<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Feature;

use DateTimeImmutable;
use Illuminate\Support\Facades\Http;
use QemaIt\EgyptianEInvoice\Enums\DocumentStatus;
use QemaIt\EgyptianEInvoice\Enums\DocumentType;
use QemaIt\EgyptianEInvoice\Tests\TestCase;

final class ReadEndpointsTest extends TestCase
{
    private function pathOf($request): string
    {
        return (string) parse_url($request->url(), PHP_URL_PATH);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
            'api.preprod.invoicing.eta.gov.eg/*' => Http::response(['ok' => true], 200),
        ]);
    }

    public function test_البحث_بيبعت_الفلاتر_صح(): void
    {
        $this->eta()->searchDocuments([
            'pageSize' => 50,
            'status' => DocumentStatus::Valid,
            'documentType' => DocumentType::Invoice,
            'issueDateFrom' => new DateTimeImmutable('2026-01-01 00:00:00'),
            'uuid' => '',
        ]);

        Http::assertSent(function ($request) {
            $query = $request->data();

            return str_ends_with($this->pathOf($request), '/api/v1.0/documents/search')
                && $request['pageSize'] === 50
                && $request['status'] === 'Valid'
                && $request['documentType'] === 'I'
                && $request['issueDateFrom'] === '2026-01-01T00:00:00'
                && ! array_key_exists('uuid', $request->data());
        });
    }

    public function test_آخر_المستندات(): void
    {
        $this->eta()->recentDocuments(['pageNo' => 1, 'pageSize' => 10]);

        Http::assertSent(fn ($request) => str_ends_with($this->pathOf($request), '/api/v1.0/documents/recent')
            && $request['pageNo'] === 1);
    }

    public function test_تفاصيل_و_ملف_المستند(): void
    {
        $this->eta()->documentDetails('uuid-1');
        $this->eta()->submission('sub-1', 5);

        Http::assertSent(fn ($request) => str_ends_with($this->pathOf($request), '/api/v1/documents/uuid-1/details'));
        Http::assertSent(fn ($request) => str_contains($this->pathOf($request), '/api/v1.0/documentSubmissions/sub-1')
            && $request['PageSize'] === 5);
    }

    public function test_انواع_المستندات_والاتصال(): void
    {
        $this->eta()->documentTypes();
        $this->eta()->documentType('I');
        $this->eta()->documentTypeVersion('I', '1.0');

        Http::assertSent(fn ($request) => str_ends_with($this->pathOf($request), '/api/v1/documenttypes'));
        Http::assertSent(fn ($request) => str_ends_with($this->pathOf($request), '/api/v1/documenttypes/I'));
        Http::assertSent(fn ($request) => str_ends_with($this->pathOf($request), '/api/v1/documenttypes/I/versions/1.0'));
    }

    public function test_فحص_الاتصال_بيرجع_صح(): void
    {
        $this->assertTrue($this->eta()->checkConnection());
    }

    public function test_اكواد_EGS(): void
    {
        $this->eta()->createEgsCodes([['codeType' => 'EGS', 'itemCode' => 'EG-1', 'codeName' => 'Test']]);
        $this->eta()->publishedCodes('EGS', ['Ps' => 10]);
        $this->eta()->codeDetails('EGS', 'EG-1');
        $this->eta()->myCodeRequests(['Status' => 'Approved']);

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_ends_with($this->pathOf($request), '/api/v1.0/codetypes/requests/codes')
            && $request['items'][0]['itemCode'] === 'EG-1');
        Http::assertSent(fn ($request) => str_ends_with($this->pathOf($request), '/api/v1.0/codetypes/EGS/codes')
            && $request['Ps'] === 10);
        Http::assertSent(fn ($request) => str_ends_with($this->pathOf($request), '/api/v1.0/codetypes/EGS/codes/EG-1'));
        Http::assertSent(fn ($request) => str_ends_with($this->pathOf($request), '/api/v1.0/codetypes/requests/my'));
    }

    public function test_الايصالات(): void
    {
        $this->eta()->submitReceipts([['header' => ['receiptNumber' => '1']]]);
        $this->eta()->receiptDetails('uuid-r');
        $this->eta()->recentReceipts(['PageSize' => 20]);

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_ends_with($this->pathOf($request), '/api/v1/receiptsubmissions')
            && $request['receipts'][0]['header']['receiptNumber'] === '1');
        Http::assertSent(fn ($request) => str_ends_with($this->pathOf($request), '/api/v1/receipts/uuid-r/details'));
        Http::assertSent(fn ($request) => str_ends_with($this->pathOf($request), '/api/v1/receipts/recent')
            && $request['PageSize'] === 20);
    }
}
