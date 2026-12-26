<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Feature;

use QemaIt\EgyptianEInvoice\Tests\TestCase;

final class PingRouteTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('egyptian-einvoice.routes.ping.enabled', true);
    }

    public function test_راوت_الping_بيرد_Pong(): void
    {
        $response = $this->put('/eta/ping');

        $response->assertStatus(200);
        $this->assertSame('Pong', $response->getContent());
    }

    public function test_دالة_ping_بترجع_نفس_الرد(): void
    {
        $this->assertSame('Pong', $this->eta()->ping());
    }
}
