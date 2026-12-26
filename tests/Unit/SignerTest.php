<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QemaIt\EgyptianEInvoice\Exceptions\SigningException;
use QemaIt\EgyptianEInvoice\Signing\NullSigner;

final class SignerTest extends TestCase
{
    public function test_التوقيع_الافتراضي_بيوضح_انه_محتاج_شهادة(): void
    {
        $this->expectException(SigningException::class);
        $this->expectExceptionMessage('شهادة');

        (new NullSigner())->sign(['documentType' => 'I']);
    }
}
