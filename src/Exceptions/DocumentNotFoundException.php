<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Exceptions;

/** المستند أو الإرسال مش موجود عند المصلحة (404). */
final class DocumentNotFoundException extends EgyptianEInvoiceException
{
    public static function forUrl(string $url, string $body): self
    {
        return new self(
            'المستند مش موجود عند مصلحة الضرائب. راجع الـ UUID أو الـ submission id.',
            ['url' => $url, 'body' => $body]
        );
    }
}
