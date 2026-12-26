<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * فاساد مختصر: EgyptianEInvoice::submitDocument(...) بدل ما تحقن الكلاس.
 *
 * @mixin \QemaIt\EgyptianEInvoice\EgyptianEInvoice
 */
final class EgyptianEInvoice extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \QemaIt\EgyptianEInvoice\EgyptianEInvoice::class;
    }
}
