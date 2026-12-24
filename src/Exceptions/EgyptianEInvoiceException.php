<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Exceptions;

use RuntimeException;
use Throwable;

/**
 * أصل كل أخطاء المكتبة.
 *
 * بنحتفظ مع الخطأ بتفاصيل الرد الأصلي (الرابط، الحالة، جسم الرد) عشان تقدر
 * تسجله أو تعرضه للمستخدم من غير ما تحتاج تفك الرسالة.
 */
class EgyptianEInvoiceException extends RuntimeException
{
    protected array $context;

    public function __construct(string $message = '', array $context = [], ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->context = $context;
    }

    /** التفاصيل اللي الرد الأصلي رجع بها. */
    public function context(): array
    {
        return $this->context;
    }
}
