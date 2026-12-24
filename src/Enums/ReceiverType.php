<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Enums;

/**
 * نوع الطرف التاني في المستند: B شركة، P شخص، F جهة أجنبية.
 * بيستخدم للمُصدر والمستلم الاتنين.
 */
enum ReceiverType: string
{
    case Business = 'B';
    case Person = 'P';
    case Foreign = 'F';
}
