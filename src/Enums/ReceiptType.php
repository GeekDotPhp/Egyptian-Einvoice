<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Enums;

/**
 * نوع الإيصال: S بيع، R مرتجع.
 * الإصدار الحالي من النماذج 1.2، وهو اللي بيتبعت في typeVersion.
 */
enum ReceiptType: string
{
    case Sale = 'S';
    case Return = 'R';
}
