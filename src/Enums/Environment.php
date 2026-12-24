<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Enums;

use QemaIt\EgyptianEInvoice\Exceptions\ConfigurationException;

/**
 * بيئة المصلحة: preprod (اختبار) ولا production.
 * الروابط الرسمية هنا، ومش محتاج تحطها في الإعدادات إلا لو بتعمل testing محلي.
 */
enum Environment: string
{
    case Preprod = 'preprod';
    case Production = 'production';

    public static function fromConfig(?string $value): self
    {
        $value = strtolower(trim((string) $value));

        // لو الإعداد فاضي أو مش متحدد، بنشتغل على بيئة الاختبار
        if ($value === '') {
            return self::Preprod;
        }

        return match ($value) {
            'preprod', 'pre-prod', 'sandbox', 'test', 'testing', 'staging' => self::Preprod,
            'production', 'prod', 'live' => self::Production,
            default => throw ConfigurationException::invalid(
                'environment',
                "البيئة \"{$value}\" مش معروفة. اختار preprod أو production."
            ),
        };
    }

    public function identityUrl(): string
    {
        return match ($this) {
            self::Preprod => 'https://id.preprod.eta.gov.eg',
            self::Production => 'https://id.eta.gov.eg',
        };
    }

    public function apiUrl(): string
    {
        return match ($this) {
            self::Preprod => 'https://api.preprod.invoicing.eta.gov.eg',
            self::Production => 'https://api.invoicing.eta.gov.eg',
        };
    }

    public function isProduction(): bool
    {
        return $this === self::Production;
    }

    public function label(): string
    {
        return match ($this) {
            self::Preprod => 'بيئة الاختبار (preprod)',
            self::Production => 'البيئة الحقيقية (production)',
        };
    }
}
