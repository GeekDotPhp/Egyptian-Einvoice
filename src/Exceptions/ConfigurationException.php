<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Exceptions;

/** إعداد ناقص أو غلط. غالبًا أول حاجة هتشوفها وانت بتركب المكتبة. */
final class ConfigurationException extends EgyptianEInvoiceException
{
    public static function missing(string $key, string $envKey): self
    {
        return new self(
            "إعداد {$key} ناقص. حط {$envKey} في ملف .env أو في config/egyptian-einvoice.php.",
            ['key' => $key, 'env' => $envKey]
        );
    }

    public static function invalid(string $key, string $reason): self
    {
        return new self("إعداد {$key} غلط: {$reason}", ['key' => $key]);
    }
}
