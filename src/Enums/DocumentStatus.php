<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Enums;

/**
 * الحالات اللي بتفلتر بيها في البحث. القيم Capitalized زي التوثيق الرسمي.
 */
enum DocumentStatus: string
{
    case Submitted = 'Submitted';
    case Valid = 'Valid';
    case Invalid = 'Invalid';
    case Cancelled = 'Cancelled';
    case Rejected = 'Rejected';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'مُرسل',
            self::Valid => 'سليم ومقبول',
            self::Invalid => 'غير صالح',
            self::Cancelled => 'ملغي',
            self::Rejected => 'مرفوض',
        };
    }
}
