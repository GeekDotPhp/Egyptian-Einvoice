<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QemaIt\EgyptianEInvoice\Support\Redactor;

final class RedactorTest extends TestCase
{
    public function test_بيخفي_الأسرار_جوه_مصفوفات_متداخلة(): void
    {
        $clean = Redactor::redact([
            'client_id' => 'my-id',
            'client_secret' => 'super-secret',
            'nested' => [
                'access_token' => 'token-value',
                'keep' => 'ok',
            ],
        ]);

        $this->assertSame('my-id', $clean['client_id']);
        $this->assertSame('***', $clean['client_secret']);
        $this->assertSame('***', $clean['nested']['access_token']);
        $this->assertSame('ok', $clean['nested']['keep']);
        $this->assertStringNotContainsString('super-secret', json_encode($clean));
    }

    public function test_بيقصر_النص_الطويل(): void
    {
        $short = Redactor::truncate('abc', 10);
        $long = Redactor::truncate(str_repeat('x', 50), 10);

        $this->assertSame('abc', $short);
        $this->assertStringContainsString('اتقص', $long);
        $this->assertLessThan(50, mb_strlen($long));
    }
}
