<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Exceptions;

/**
 * المستند ناقص قبل ما يتبعت أصلًا.
 *
 * بنمسكها هنا بدري، أحسن من رحلة إرسال كاملة تخلص برفض من المصلحة.
 */
final class InvalidDocumentException extends EgyptianEInvoiceException
{
    public static function missingField(string $field): self
    {
        return new self(
            "المستند ناقص: الحقل \"{$field}\" مطلوب.",
            ['field' => $field]
        );
    }

    public static function emptyLines(): self
    {
        return new self('المستند مش فيه أي سطر (invoiceLines). لازم سطر واحد على الأقل.');
    }

    public static function emptyList(string $field): self
    {
        return new self(
            "لازم تبعت {$field} واحد على الأقل.",
            ['field' => $field]
        );
    }
}
