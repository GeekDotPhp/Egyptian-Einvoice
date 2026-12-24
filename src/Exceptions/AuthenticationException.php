<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Exceptions;

use Throwable;

/** فشل الدخول: التوكن مااتجابش، أو الطلب اترفض عشان الصلاحية. */
final class AuthenticationException extends EgyptianEInvoiceException
{
    public static function tokenRequestFailed(int $status, string $body): self
    {
        return new self(
            'مقدرناش نجيب access token من مصلحة الضرائب (HTTP '.$status.'). راجع الـ client_id والـ client_secret والبيئة (preprod ولا production).',
            ['status' => $status, 'body' => $body]
        );
    }

    public static function invalidTokenResponse(string $body): self
    {
        return new self(
            'رد سيرفر الهوية مش فيه access_token. غالبًا الـ scope أو بيانات الاعتماد مش مظبوطة.',
            ['body' => $body]
        );
    }

    public static function connectionFailed(string $url, Throwable $previous): self
    {
        return new self(
            'مقدرناش نوصل لسيرفر الهوية بتاع مصلحة الضرائب ('.$url.'). راجع النت أو الفايروول.',
            ['url' => $url],
            $previous
        );
    }

    public static function unauthorized(string $url, string $body): self
    {
        return new self(
            'مصلحة الضرائب رفضت الطلب (401 - غير مصرح). التوكن انتهى أو مش صالح، جرّب تجدد التوكن.',
            ['url' => $url, 'body' => $body]
        );
    }

    public static function forbidden(string $url, string $body): self
    {
        return new self(
            'مصلحة الضرائب رفضت الطلب (403 - ممنوع). راجع إن الـ scope فيه صلاحية للـ API ده.',
            ['url' => $url, 'body' => $body]
        );
    }
}
