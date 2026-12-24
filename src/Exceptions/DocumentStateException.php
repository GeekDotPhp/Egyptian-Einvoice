<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Exceptions;

/** إلغاء أو رفض من غير uuid أو من غير سبب. */
final class DocumentStateException extends EgyptianEInvoiceException
{
    public static function missingUuid(string $action): self
    {
        return new self(
            "مقدرناش نعمل {$action}: الـ UUID بتاع المستند فاضي.",
            ['action' => $action]
        );
    }

    public static function missingReason(string $action): self
    {
        return new self(
            "مقدرناش نعمل {$action}: لازم تكتب سبب واضح، المصلحة بترفض الطلب من غير سبب.",
            ['action' => $action]
        );
    }
}
