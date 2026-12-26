<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Feature;

use Illuminate\Support\Facades\Http;
use Psr\Log\AbstractLogger;
use QemaIt\EgyptianEInvoice\Auth\TokenManager;
use QemaIt\EgyptianEInvoice\EgyptianEInvoice;
use QemaIt\EgyptianEInvoice\Tests\TestCase;

final class LoggingTest extends TestCase
{
    public function test_اللوج_عمره_ما_بيحتوي_على_اسرار(): void
    {
        $lines = [];

        $logger = new class($lines) extends AbstractLogger
        {
            /** @var array<int, string> */
            public array $lines = [];

            public function __construct(array &$lines)
            {
                $this->lines = &$lines;
            }

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->lines[] = $message.' '.json_encode($context, JSON_UNESCAPED_UNICODE);
            }
        };

        config(['egyptian-einvoice.logging.enabled' => true]);

        $this->app->instance('log', $logger);
        $this->app->forgetInstance(TokenManager::class);
        $this->app->forgetInstance(EgyptianEInvoice::class);

        Http::fake([
            'id.preprod.eta.gov.eg/*' => Http::response($this->tokenPayload('very-secret-token'), 200),
            'api.preprod.invoicing.eta.gov.eg/*' => Http::response(['ok' => true], 200),
        ]);

        $this->eta()->documentTypes();

        $all = implode("\n", $lines);

        $this->assertNotSame('', $all, 'لازم يكون فيه لوج');
        $this->assertStringNotContainsString('test-client-secret', $all);
        $this->assertStringNotContainsString('very-secret-token', $all);
    }
}
