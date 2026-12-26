<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Feature;

use Illuminate\Support\Facades\Http;
use QemaIt\EgyptianEInvoice\Exceptions\AuthenticationException;
use QemaIt\EgyptianEInvoice\Exceptions\DocumentNotFoundException;
use QemaIt\EgyptianEInvoice\Exceptions\RequestException;
use QemaIt\EgyptianEInvoice\Exceptions\ValidationException;
use QemaIt\EgyptianEInvoice\Tests\TestCase;

final class ErrorHandlingTest extends TestCase
{
    private function fakeWith(int $status, array $body): void
    {
        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
            'api.preprod.invoicing.eta.gov.eg/*' => Http::response($body, $status),
        ]);
    }

    public function test_422_بيطلع_الاخطاء_بالتفصيل(): void
    {
        $this->fakeWith(422, ['errors' => ['issuer.id' => ['Required']]]);

        try {
            $this->eta()->documentTypes();
            $this->fail('لازم يرمي استثناء');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('مرفوضة', $e->getMessage());
            $this->assertSame(['issuer.id' => ['Required']], $e->errors());
            $this->assertSame('issuer.id: Required', $e->firstError());
        }
    }

    public function test_400_بيتعامل_معاه_كرفض_بيانات(): void
    {
        $this->fakeWith(400, ['message' => 'Bad request']);

        $this->expectException(ValidationException::class);

        $this->eta()->documentTypes();
    }

    public function test_404_بيقول_ان_المستند_مش_موجود(): void
    {
        $this->fakeWith(404, ['message' => 'not found']);

        $this->expectException(DocumentNotFoundException::class);

        $this->eta()->documentDetails('nope');
    }

    public function test_403_بيقول_ان_الصلاحية_ناقصة(): void
    {
        $this->fakeWith(403, ['message' => 'forbidden']);

        $this->expectException(AuthenticationException::class);

        $this->eta()->documentTypes();
    }

    public function test_رد_مش_JSON_بيطلع_خطأ_واضح(): void
    {
        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
            'api.preprod.invoicing.eta.gov.eg/*' => Http::response('<html>oops</html>', 200),
        ]);

        $this->expectException(RequestException::class);

        $this->eta()->documentTypes();
    }
}
