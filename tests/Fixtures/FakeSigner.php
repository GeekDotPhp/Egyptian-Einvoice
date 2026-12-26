<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Tests\Fixtures;

use QemaIt\EgyptianEInvoice\Contracts\DocumentSigner;

/**
 * Signer وهمي للاختبارات بس. مش بيعمل توقيع حقيقي.
 */
final class FakeSigner implements DocumentSigner
{
    public function sign(array $document): array
    {
        return [
            'signatureType' => 'I',
            'value' => 'fake-signature-value',
        ];
    }
}
