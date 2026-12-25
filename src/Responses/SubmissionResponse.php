<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Responses;

/**
 * رد الإرسال: الـ submission id، والمستندات اللي اتقبلت واللي اترفضت.
 *
 * ETA بترجع 202 حتى لو فيه مستندات مرفوضة، فمتعتبرش النجاح من الـ HTTP status.
 */
final class SubmissionResponse
{
    public function __construct(
        public readonly ?string $submissionId,
        public readonly array $accepted,
        public readonly array $rejected,
        public readonly array $raw = [],
    ) {
    }

    public static function fromArray(array $data): self
    {
        // اسم الحقل مش ثابت في التوثيق، فبنجرب التلاتة
        $submissionId = $data['submissionId'] ?? $data['submissionUUID'] ?? $data['submissionUuid'] ?? null;

        return new self(
            $submissionId === null ? null : (string) $submissionId,
            is_array($data['acceptedDocuments'] ?? null) ? $data['acceptedDocuments'] : [],
            is_array($data['rejectedDocuments'] ?? null) ? $data['rejectedDocuments'] : [],
            $data,
        );
    }

    public function acceptedCount(): int
    {
        return count($this->accepted);
    }

    public function rejectedCount(): int
    {
        return count($this->rejected);
    }

    public function fullyAccepted(): bool
    {
        return $this->rejected === [] && $this->accepted !== [];
    }

    public function hasRejections(): bool
    {
        return $this->rejected !== [];
    }

    public function firstRejectionReason(): ?string
    {
        $first = $this->rejected[0] ?? null;

        if (! is_array($first)) {
            return null;
        }

        $error = $first['error'] ?? null;

        if (is_array($error)) {
            return isset($error['message']) ? (string) $error['message'] : null;
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function rejected(): array
    {
        return $this->rejected;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function accepted(): array
    {
        return $this->accepted;
    }

    public function toArray(): array
    {
        return $this->raw;
    }
}
