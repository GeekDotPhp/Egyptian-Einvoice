<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Exceptions;

/**
 * المصلحة رفضت البيانات نفسها (400 / 409 / 422).
 *
 * التفاصيل بتتحفظ في errors() زي ما رجعت، عشان تعرضها في الفورم على طول
 * بدل ما تفك رسالة نصية.
 */
final class ValidationException extends EgyptianEInvoiceException
{
    private array $errors;

    public function __construct(string $message, array $errors = [], int $status = 0, string $rawBody = '')
    {
        parent::__construct($message, ['status' => $status, 'body' => $rawBody]);
        $this->errors = $errors;
    }

    public static function fromResponse(int $status, array $errors, string $rawBody): self
    {
        $first = self::firstMessage($errors);

        $message = 'البيانات مرفوضة من مصلحة الضرائب (HTTP '.$status.').';
        if ($first !== null) {
            $message .= ' أول خطأ: '.$first;
        }

        return new self($message, $errors, $status, $rawBody);
    }

    /**
     * @return array<int|string, mixed>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /** أول رسالة خطأ كنص، عشان اللوج أو الـ flash message. */
    public function firstError(): ?string
    {
        return self::firstMessage($this->errors);
    }

    private static function firstMessage(array $errors): ?string
    {
        foreach ($errors as $key => $value) {
            if (is_string($value) && $value !== '') {
                return is_string($key) ? "{$key}: {$value}" : $value;
            }

            if (is_array($value)) {
                $nested = self::firstMessage($value);
                if ($nested !== null) {
                    return is_string($key) ? "{$key}: {$nested}" : $nested;
                }
            }
        }

        return null;
    }
}
