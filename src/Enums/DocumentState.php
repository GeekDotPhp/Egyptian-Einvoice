<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Enums;

/**
 * الحالة اللي بنبعتها في طلب تغيير حالة المستند (cancel / reject).
 *
 * خد بالك: القيم هنا small letters، عكس DocumentStatus اللي Capitalized.
 * الـ API بيرفض الطلب لو بعت واحدة مكان التانية.
 */
enum DocumentState: string
{
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Cancelled => 'إلغاء',
            self::Rejected => 'رفض',
        };
    }
}
