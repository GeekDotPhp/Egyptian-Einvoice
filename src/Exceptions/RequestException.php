<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Exceptions;

use Throwable;

/** مشاكل الاتصال، أو رد من السيرفر مش زي ما نتوقع. */
final class RequestException extends EgyptianEInvoiceException
{
    public static function connectionFailed(string $url, ?Throwable $previous = null): self
    {
        return new self(
            'مشكلة في الاتصال بسيرفر مصلحة الضرائب ('.$url.'). جرّب تاني بعد شوية.',
            ['url' => $url],
            $previous
        );
    }

    public static function rateLimited(string $url): self
    {
        return new self(
            'عدد الطلبات كتر عن الحد المسموح (429). استنى شوية قبل ما تحاول تاني.',
            ['url' => $url, 'status' => 429]
        );
    }

    public static function serverError(string $url, int $status, string $body): self
    {
        return new self(
            'سيرفر مصلحة الضرائب رجّع خطأ (HTTP '.$status.'). جرّب تاني، ولو المشكلة فضلت راجع الرد اللي في context.',
            ['url' => $url, 'status' => $status, 'body' => $body]
        );
    }

    public static function unexpectedResponse(string $url, int $status, string $body): self
    {
        return new self(
            'رد غير متوقع من مصلحة الضرائب (HTTP '.$status.') - مش JSON صالح.',
            ['url' => $url, 'status' => $status, 'body' => $body]
        );
    }

    public static function unsupportedMethod(string $method): self
    {
        return new self("نوع الطلب \"{$method}\" مش مدعوم في المكتبة.", ['method' => $method]);
    }
}
