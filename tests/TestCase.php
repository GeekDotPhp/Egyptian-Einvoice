<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use QemaIt\EgyptianEInvoice\EgyptianEInvoice;
use QemaIt\EgyptianEInvoice\EgyptianEInvoiceServiceProvider;

/**
 * أصل كل الاختبارات: لارافيل صغير من Testbench والمكتبة مسجلة فيه.
 *
 * الإعدادات اللي تحت بتتطبق على كل تست، وأي تست عايز يغيرها بيعمل override
 * لـ defineEnvironment.
 */
abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [EgyptianEInvoiceServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('egyptian-einvoice', [
            'environment' => 'preprod',
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'scope' => 'InvoicingAPI',
            'identity_url' => null,
            'api_url' => null,
            'timeout' => 5,
            'connect_timeout' => 5,
            'retry' => [
                'times' => 3,
                'delay_ms' => 0,
                'multiplier' => 2.0,
                'statuses' => [429, 500, 502, 503, 504],
            ],
            'cache' => [
                'store' => 'array',
                'prefix' => 'egyptian-einvoice',
                'safety_margin' => 60,
            ],
            'logging' => [
                'enabled' => false,
                'channel' => null,
                'level' => 'debug',
                'max_body_length' => 2000,
            ],
            'signer' => \QemaIt\EgyptianEInvoice\Signing\NullSigner::class,
            'routes' => [
                'ping' => [
                    'enabled' => false,
                    'path' => 'eta/ping',
                    'middleware' => [],
                ],
            ],
        ]);
    }

    protected function eta(): EgyptianEInvoice
    {
        return $this->app->make(EgyptianEInvoice::class);
    }

    /** الرد اللي سيرفر الهوية بيرجعه في الاختبارات. */
    protected function tokenPayload(string $token = 'fake-access-token', int $expiresIn = 3600): array
    {
        return [
            'access_token' => $token,
            'expires_in' => $expiresIn,
            'token_type' => 'Bearer',
        ];
    }
}
