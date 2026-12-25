<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

use QemaIt\EgyptianEInvoice\Enums\ReceiverType;

/**
 * المُصدر: الشركة اللي بتطلع الفاتورة.
 *
 * النوع هنا B شركة و P شخص و F جهة أجنبية، وهو نفسه نوع المستلم،
 * فمفيش داعي لـ enum تاني بيعمل نفس الحاجة.
 */
final class Issuer
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly ?Address $address = null,
        public readonly ReceiverType|string $type = ReceiverType::Business,
    ) {
    }

    public function toArray(): array
    {
        $data = [
            'type' => $this->type instanceof ReceiverType ? $this->type->value : $this->type,
            'id' => $this->id,
            'name' => $this->name,
        ];

        if ($this->address !== null) {
            $data['address'] = $this->address->toArray();
        }

        return $data;
    }
}
