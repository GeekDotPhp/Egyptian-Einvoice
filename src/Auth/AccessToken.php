<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Auth;

use DateTimeImmutable;
use DateTimeInterface;

/** التوكن ووقت انتهائه. بيتخزن في الكاش بنفس الشكل اللي بيتقرا بيه. */
final class AccessToken
{
    public function __construct(
        public readonly string $value,
        public readonly ?DateTimeImmutable $expiresAt = null,
        public readonly string $tokenType = 'Bearer',
    ) {
    }

    /** رد سيرفر الهوية بيرجع expires_in بالثواني، مش تاريخ. */
    public static function fromResponse(array $data): self
    {
        $expiresIn = (int) ($data['expires_in'] ?? 3600);
        $expiresAt = (new DateTimeImmutable())->modify('+'.max(0, $expiresIn).' seconds');

        return new self(
            (string) $data['access_token'],
            $expiresAt,
            (string) ($data['token_type'] ?? 'Bearer'),
        );
    }

    public static function fromArray(array $data): self
    {
        $expiresAt = isset($data['expires_at'])
            ? (new DateTimeImmutable())->setTimestamp((int) $data['expires_at'])
            : null;

        return new self(
            (string) ($data['access_token'] ?? ''),
            $expiresAt,
            (string) ($data['token_type'] ?? 'Bearer'),
        );
    }

    public function toArray(): array
    {
        return [
            'access_token' => $this->value,
            'token_type' => $this->tokenType,
            'expires_at' => $this->expiresAt?->getTimestamp(),
        ];
    }

    /** بنعتبره منتهي قبل ميعاده بشوية، عشان ميبعتش طلب وهو بيموت */
    public function isExpired(int $safetyMarginSeconds = 0): bool
    {
        if ($this->value === '') {
            return true;
        }

        if ($this->expiresAt === null) {
            return false;
        }

        return $this->expiresAt->getTimestamp() - $safetyMarginSeconds <= time();
    }

    public function remainingSeconds(?DateTimeInterface $now = null): int
    {
        if ($this->expiresAt === null) {
            return 0;
        }

        return max(0, $this->expiresAt->getTimestamp() - ($now ?? new DateTimeImmutable())->getTimestamp());
    }

    public function authorizationHeader(): string
    {
        return trim($this->tokenType.' '.$this->value);
    }
}
