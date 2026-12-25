<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Support;

/**
 * بتشيل الأسرار من أي بيانات رايحة للوج أو لرسالة خطأ.
 *
 * الـ client_secret والتوكن والتوقيع ممكن يظهروا في الـ payload من غير ما
 * تاخد بالك، ومرة واحدة كفاية إنهم يتسجلوا في لوج وتبقى مشكلة.
 */
final class Redactor
{
    private const SECRET_KEYS = [
        'client_secret',
        'secret',
        'access_token',
        'refresh_token',
        'id_token',
        'token',
        'password',
        'authorization',
        'api_key',
        'signature',
        'value',
    ];

    public static function redact(array $data, string $mask = '***'): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SECRET_KEYS, true)) {
                $clean[$key] = $mask;

                continue;
            }

            $clean[$key] = is_array($value) ? self::redact($value, $mask) : $value;
        }

        return $clean;
    }

    /** الردود الطويلة بتتقص في اللوج، مش بنسجله كله. */
    public static function truncate(string $body, int $maxLength = 2000): string
    {
        if ($maxLength <= 0 || mb_strlen($body) <= $maxLength) {
            return $body;
        }

        return mb_substr($body, 0, $maxLength).'...[اتقص]';
    }
}
