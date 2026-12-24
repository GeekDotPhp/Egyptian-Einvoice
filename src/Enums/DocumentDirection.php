<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Enums;

/** اتجاه المستند في البحث: اللي انت بعته، ولا اللي وصلك. */
enum DocumentDirection: string
{
    case Submitted = 'Submitted';
    case Received = 'Received';
}
