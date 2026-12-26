<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use QemaIt\EgyptianEInvoice\Exceptions\RequestException;
use QemaIt\EgyptianEInvoice\Tests\TestCase;

final class RetryTest extends TestCase
{
    public function test_بيعيد_المحاولة_لما_السيرفر_يرجع_500(): void
    {
        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
            'api.preprod.invoicing.eta.gov.eg/api/v1/documenttypes' => Http::sequence()
                ->push(['error' => 'boom'], 500)
                ->push(['ok' => true], 200),
        ]);

        $this->assertSame(['ok' => true], $this->eta()->documentTypes());
        Http::assertSentCount(3); // توكن + طلب فاشل + طلب ناجح
    }

    public function test_بيعيد_بعد_مشكلة_اتصال(): void
    {
        $calls = 0;

        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
            'api.preprod.invoicing.eta.gov.eg/api/v1/documenttypes' => function () use (&$calls) {
                $calls++;

                if ($calls === 1) {
                    throw new ConnectionException('timeout');
                }

                return Http::response(['ok' => true], 200);
            },
        ]);

        $this->assertSame(['ok' => true], $this->eta()->documentTypes());
        $this->assertSame(2, $calls);
    }

    public function test_بيجدد_التوكن_ويحاول_تاني_لما_يرجع_401(): void
    {
        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::sequence()
                ->push($this->tokenPayload('token-1'), 200)
                ->push($this->tokenPayload('token-2'), 200),
            'api.preprod.invoicing.eta.gov.eg/api/v1/documenttypes' => Http::sequence()
                ->push(['message' => 'expired'], 401)
                ->push(['ok' => true], 200),
        ]);

        $this->assertSame(['ok' => true], $this->eta()->documentTypes());

        $apiCalls = collect(Http::recorded())
            ->filter(fn ($pair) => str_contains($pair[0]->url(), 'invoicing.eta.gov.eg'))
            ->values();

        $this->assertCount(2, $apiCalls);
        $this->assertSame('Bearer token-1', $apiCalls[0][0]->header('Authorization')[0]);
        $this->assertSame('Bearer token-2', $apiCalls[1][0]->header('Authorization')[0]);
    }

    public function test_لما_المحاولات_تخلص_بيطلع_خطأ_واضح(): void
    {
        config(['egyptian-einvoice.retry.times' => 2]);
        $this->app->forgetInstance(\QemaIt\EgyptianEInvoice\Auth\TokenManager::class);

        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
            'api.preprod.invoicing.eta.gov.eg/*' => Http::response(['error' => 'down'], 503),
        ]);

        $this->expectException(RequestException::class);

        $this->eta()->documentTypes();
    }

    public function test_429_بيطلع_رسالة_الحد_المسموح(): void
    {
        config(['egyptian-einvoice.retry.times' => 1]);
        $this->app->forgetInstance(\QemaIt\EgyptianEInvoice\Auth\TokenManager::class);

        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
            'api.preprod.invoicing.eta.gov.eg/*' => Http::response(['error' => 'slow down'], 429),
        ]);

        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('429');

        $this->eta()->documentTypes();
    }
}
