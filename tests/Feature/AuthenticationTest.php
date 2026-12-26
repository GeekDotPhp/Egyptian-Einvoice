<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Feature;

use Illuminate\Support\Facades\Http;
use QemaIt\EgyptianEInvoice\Auth\TokenManager;
use QemaIt\EgyptianEInvoice\Exceptions\AuthenticationException;
use QemaIt\EgyptianEInvoice\Exceptions\ConfigurationException;
use QemaIt\EgyptianEInvoice\Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    public function test_بيجيب_التوكن_ببيانات_صحيحة_ويخزنه(): void
    {
        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
        ]);

        $token = $this->eta()->token();

        $this->assertSame('fake-access-token', $token->value);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://id.preprod.eta.gov.eg/connect/token'
                && $request['grant_type'] === 'client_credentials'
                && $request['client_id'] === 'test-client-id'
                && $request['client_secret'] === 'test-client-secret'
                && $request['scope'] === 'InvoicingAPI';
        });

        // تاني مرة من الكاش، مفيش طلب جديد
        $this->eta()->token();
        Http::assertSentCount(1);
    }

    public function test_التجديد_بيجيب_توكن_جديد(): void
    {
        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::sequence()
                ->push($this->tokenPayload('first-token'), 200)
                ->push($this->tokenPayload('second-token'), 200),
        ]);

        $this->assertSame('first-token', $this->eta()->token()->value);
        $this->assertSame('second-token', $this->eta()->refreshToken()->value);
        Http::assertSentCount(2);
    }

    public function test_بيستخدم_البيئة_الحقيقية_لما_تتظبط(): void
    {
        config(['egyptian-einvoice.environment' => 'production']);
        $this->app->forgetInstance(TokenManager::class);

        Http::fake([
            'id.eta.gov.eg/*' => Http::response($this->tokenPayload(), 200),
        ]);

        $this->eta()->token();

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://id.eta.gov.eg/'));
    }

    public function test_بيقول_بوضوح_لو_الاعدادات_ناقصة(): void
    {
        config(['egyptian-einvoice.client_id' => null]);
        $this->app->forgetInstance(TokenManager::class);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('ETA_CLIENT_ID');

        $this->eta()->token();
    }

    public function test_بيترجم_رفض_التوكن_لخطأ_عربي(): void
    {
        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response(['error' => 'invalid_client'], 401),
        ]);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('access token');

        $this->eta()->token();
    }
}
