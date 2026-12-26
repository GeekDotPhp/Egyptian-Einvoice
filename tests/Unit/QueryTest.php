<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use QemaIt\EgyptianEInvoice\Enums\DocumentStatus;
use QemaIt\EgyptianEInvoice\Enums\DocumentType;
use QemaIt\EgyptianEInvoice\Support\Query;

final class QueryTest extends TestCase
{
    public function test_بيشيل_الفاضي_ويحول_الانواع(): void
    {
        $clean = Query::normalize([
            'pageNo' => 1,
            'status' => DocumentStatus::Valid,
            'documentType' => DocumentType::Invoice,
            'issueDateFrom' => new DateTimeImmutable('2026-01-02 03:04:05'),
            'receiverId' => '',
            'issuerId' => null,
        ]);

        $this->assertSame([
            'pageNo' => 1,
            'status' => 'Valid',
            'documentType' => 'I',
            'issueDateFrom' => '2026-01-02T03:04:05',
        ], $clean);
    }
}
