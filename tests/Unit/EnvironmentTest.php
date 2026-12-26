<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QemaIt\EgyptianEInvoice\Enums\Environment;
use QemaIt\EgyptianEInvoice\Exceptions\ConfigurationException;

final class EnvironmentTest extends TestCase
{
    public function test_افتراضي_ساندبوكس(): void
    {
        $this->assertSame(Environment::Preprod, Environment::fromConfig(null));
        $this->assertSame(Environment::Preprod, Environment::fromConfig(''));
    }

    public function test_يقبل_أسماء_البيئات_الشائعة(): void
    {
        $this->assertSame(Environment::Preprod, Environment::fromConfig('sandbox'));
        $this->assertSame(Environment::Preprod, Environment::fromConfig('TEST'));
        $this->assertSame(Environment::Production, Environment::fromConfig('prod'));
        $this->assertSame(Environment::Production, Environment::fromConfig('Production'));
    }

    public function test_بيرفض_بيئة_غير_معروفة(): void
    {
        $this->expectException(ConfigurationException::class);

        Environment::fromConfig('mars');
    }

    public function test_الروابط_الرسمية(): void
    {
        $this->assertSame('https://id.preprod.eta.gov.eg', Environment::Preprod->identityUrl());
        $this->assertSame('https://api.preprod.invoicing.eta.gov.eg', Environment::Preprod->apiUrl());
        $this->assertSame('https://id.eta.gov.eg', Environment::Production->identityUrl());
        $this->assertSame('https://api.invoicing.eta.gov.eg', Environment::Production->apiUrl());
        $this->assertTrue(Environment::Production->isProduction());
        $this->assertFalse(Environment::Preprod->isProduction());
    }
}
