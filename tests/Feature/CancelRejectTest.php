<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Feature;

use Illuminate\Support\Facades\Http;
use QemaIt\EgyptianEInvoice\Exceptions\DocumentStateException;
use QemaIt\EgyptianEInvoice\Tests\TestCase;

final class CancelRejectTest extends TestCase
{
    private function fakeApi(): void
    {
        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
            'api.preprod.invoicing.eta.gov.eg/api/v1.0/documents/state/*' => Http::response([
                'uuid' => 'uuid-1',
                'status' => 'cancelled',
                'dateTime' => '2026-01-16T10:00:00Z',
            ], 200),
        ]);
    }

    public function test_الغاء_مستند(): void
    {
        $this->fakeApi();

        $result = $this->eta()->cancelDocument('uuid-1', 'فاتورة مكررة');

        $this->assertSame('cancelled', $result->status);
        $this->assertSame('uuid-1', $result->uuid);

        Http::assertSent(fn ($request) => $request->method() === 'PUT'
            && $request->url() === 'https://api.preprod.invoicing.eta.gov.eg/api/v1.0/documents/state/uuid-1/state'
            && $request['status'] === 'cancelled'
            && $request['reason'] === 'فاتورة مكررة');
    }

    public function test_رفض_مستند(): void
    {
        $this->fakeApi();

        $this->eta()->rejectDocument('uuid-2', 'بيانات غلط');

        Http::assertSent(fn ($request) => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/documents/state/uuid-2/state')
            && $request['status'] === 'rejected'
            && $request['reason'] === 'بيانات غلط');
    }

    public function test_رفض_الغاء_مستند(): void
    {
        $this->fakeApi();

        $this->eta()->declineCancelation('uuid-3', 'الفاتورة صحيحة');

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/documents/state/uuid-3/decline/cancelation')
            && $request['reason'] === 'الفاتورة صحيحة');
    }

    public function test_السبب_مطلوب(): void
    {
        $this->expectException(DocumentStateException::class);
        $this->expectExceptionMessage('سبب');

        $this->eta()->cancelDocument('uuid-1', '   ');
    }

    public function test_ال_uuid_مطلوب(): void
    {
        $this->expectException(DocumentStateException::class);

        $this->eta()->rejectDocument('', 'سبب');
    }
}
