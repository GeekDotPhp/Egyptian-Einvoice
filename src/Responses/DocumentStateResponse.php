<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Responses;

/** رد تغيير حالة المستند: الـ uuid والحالة الجديدة والتاريخ. */
final class DocumentStateResponse
{
    public function __construct(
        public readonly ?string $uuid,
        public readonly ?string $status,
        public readonly ?string $dateTime,
        public readonly array $raw = [],
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['uuid']) ? (string) $data['uuid'] : null,
            isset($data['status']) ? (string) $data['status'] : null,
            isset($data['dateTime']) ? (string) $data['dateTime'] : null,
            $data,
        );
    }

    public function toArray(): array
    {
        return $this->raw;
    }
}
