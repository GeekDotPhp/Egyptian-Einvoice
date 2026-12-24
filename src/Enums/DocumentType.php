<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Enums;

/**
 * أنواع المستندات: I فاتورة، C إشعار دائن، D إشعار مدين.
 *
 * دي الأنواع اللي الـ SDK الرسمي بيذكرها. لو المصلحة ضافت غيرها هتلاقيها
 * من documentTypes() وقت التشغيل، وممكن تبعت السترنج على طول.
 */
enum DocumentType: string
{
    case Invoice = 'I';
    case CreditNote = 'C';
    case DebitNote = 'D';

    public function label(): string
    {
        return match ($this) {
            self::Invoice => 'فاتورة',
            self::CreditNote => 'إشعار دائن (مرتجع)',
            self::DebitNote => 'إشعار مدين',
        };
    }
}
