<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Support;

use BackedEnum;
use DateTimeInterface;

/**
 * بتنضف الفلاتر قبل ما تتبعت.
 *
 * ETA بتفهم التواريخ بصيغة معينة وبترفض القيم الفاضية، فبنشيل null
 * والفاضي وبنحوّل الـ enums والتواريخ هنا مرة واحدة بدل ما كل استدعاء يعملها.
 */
final class Query
{
    public static function normalize(array $filters): array
    {
        $clean = [];

        foreach ($filters as $key => $value) {
            if ($value === null) {
                continue;
            }

            if ($value instanceof BackedEnum) {
                $value = $value->value;
            }

            if ($value instanceof DateTimeInterface) {
                $value = $value->format('Y-m-d\TH:i:s');
            }

            if (is_string($value) && trim($value) === '') {
                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
