<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QemaIt\EgyptianEInvoice\Auth\AccessToken;

final class AccessTokenTest extends TestCase
{
    public function test_بيبني_من_رد_الهوية(): void
    {
        $token = AccessToken::fromResponse(['access_token' => 'abc', 'expires_in' => 3600, 'token_type' => 'Bearer']);

        $this->assertSame('abc', $token->value);
        $this->assertSame('Bearer', $token->tokenType);
        $this->assertFalse($token->isExpired());
        $this->assertGreaterThan(3500, $token->remainingSeconds());
    }

    public function test_توكن_فاضي_يعتبر_منتهي(): void
    {
        $this->assertTrue((new AccessToken(''))->isExpired());
    }

    public function test_توكن_انتهى_وقته(): void
    {
        $token = new AccessToken('abc', (new \DateTimeImmutable())->modify('-1 minute'));

        $this->assertTrue($token->isExpired());
        $this->assertSame(0, $token->remainingSeconds());
    }

    public function test_بيتحول_لمصفوفة_ويرجع_تاني(): void
    {
        $token = AccessToken::fromResponse(['access_token' => 'abc', 'expires_in' => 600]);
        $restored = AccessToken::fromArray($token->toArray());

        $this->assertSame('abc', $restored->value);
        $this->assertFalse($restored->isExpired());
        $this->assertSame('Bearer abc', $restored->authorizationHeader());
    }
}
