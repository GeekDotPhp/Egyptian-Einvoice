<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Signing;

use QemaIt\EgyptianEInvoice\Contracts\DocumentSigner;
use QemaIt\EgyptianEInvoice\Exceptions\SigningException;

/**
 * الافتراضي: مش بيوقّع، بيرمي استثناء مفهوم.
 *
 * ده أحسن من محاولة توقيع بـ openssl وخلاص. المصلحة هترفض المستند وهتضيع
 * نص يوم تدور على السبب. أسرع إن المكتبة تقولك من الأول إنك محتاج شهادة
 * وكلاس توقيع بتاعك.
 */
final class NullSigner implements DocumentSigner
{
    public function sign(array $document): array
    {
        throw SigningException::notConfigured();
    }
}
