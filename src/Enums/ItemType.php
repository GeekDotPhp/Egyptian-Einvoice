<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Enums;

/** نوع كود الصنف: GS1 العالمي، أو EGS الداخلي اللي بتعمله بنفسك. */
enum ItemType: string
{
    case Gs1 = 'GS1';
    case Egs = 'EGS';
}
