<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

/**
 * عنوان الجهة (مُصدر أو مستلم).
 *
 * كل الحقول تقريبًا اختيارية، واللي مش هتبعته بيتشال من الطلب.
 */
final class Address
{
    public function __construct(
        public readonly string $country = 'EG',
        public readonly ?string $governate = null,
        public readonly ?string $regionCity = null,
        public readonly ?string $street = null,
        public readonly ?string $buildingNumber = null,
        public readonly ?string $postalCode = null,
        public readonly ?string $floor = null,
        public readonly ?string $room = null,
        public readonly ?string $landmark = null,
        public readonly ?string $additionalInformation = null,
        public readonly ?string $branchID = null,
    ) {
    }

    public function toArray(): array
    {
        return array_filter([
            'branchID' => $this->branchID,
            'country' => $this->country,
            'governate' => $this->governate,
            'regionCity' => $this->regionCity,
            'street' => $this->street,
            'buildingNumber' => $this->buildingNumber,
            'postalCode' => $this->postalCode,
            'floor' => $this->floor,
            'room' => $this->room,
            'landmark' => $this->landmark,
            'additionalInformation' => $this->additionalInformation,
        ], static fn ($value) => $value !== null && $value !== '');
    }
}
