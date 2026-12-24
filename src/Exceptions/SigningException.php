<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Exceptions;

/** التوقيع الرقمي: مفيش signer، أو التوقيع رجع فاضي. */
final class SigningException extends EgyptianEInvoiceException
{
    public static function notConfigured(): self
    {
        return new self(
            'مفيش signer متظبط. التوقيع الرقمي محتاج شهادة/USB token معتمد، '
            .'فاعمل كلاس بيطبق QemaIt\EgyptianEInvoice\Contracts\DocumentSigner وحطه في إعداد signer.'
        );
    }

    public static function missingSignature(): self
    {
        return new self(
            'المستند مش موقّع. مصلحة الضرائب بترفض أي مستند من غير توقيع رقمي صحيح، '
            .'مرر signer أو ضيف التوقيع بنفسك في الحقل signatures.'
        );
    }
}
