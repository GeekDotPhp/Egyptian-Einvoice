<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Dto;

use DateTimeInterface;
use QemaIt\EgyptianEInvoice\Enums\DocumentType;
use QemaIt\EgyptianEInvoice\Exceptions\InvalidDocumentException;

/**
 * مستند الفاتورة الإلكترونية (فاتورة / إشعار دائن / إشعار مدين).
 *
 * أي حقل سايبه null بيتشال من الطلب قبل ما يتبعت. ETA بترفض المستند لو فيه
 * حقل فاضي، فالتشيل ده مش تجميل.
 */
final class Document
{
    /**
     * @param  array<int, InvoiceLine>  $invoiceLines
     * @param  array<int, TaxTotal>  $taxTotals
     * @param  array<int, array<string, mixed>>  $signatures
     */
    public function __construct(
        public readonly Issuer $issuer,
        public readonly Receiver $receiver,
        public readonly DocumentType|string $documentType,
        public readonly string $documentTypeVersion,
        public readonly DateTimeInterface|string $dateTimeIssued,
        public readonly array $invoiceLines = [],
        public readonly float|int|null $totalSalesAmount = null,
        public readonly float|int|null $netAmount = null,
        public readonly float|int|null $totalAmount = null,
        public readonly float|int|null $totalDiscountAmount = null,
        public readonly float|int|null $extraDiscountAmount = null,
        public readonly float|int|null $totalItemsDiscountAmount = null,
        public readonly array $taxTotals = [],
        public readonly ?string $internalID = null,
        public readonly ?string $taxpayerActivityCode = null,
        public readonly ?string $purchaseOrderReference = null,
        public readonly ?string $purchaseOrderDescription = null,
        public readonly ?string $salesOrderReference = null,
        public readonly ?string $salesOrderDescription = null,
        public readonly ?string $proformaInvoiceNumber = null,
        public readonly ?Payment $payment = null,
        public readonly ?Delivery $delivery = null,
        public readonly array $signatures = [],
    ) {
    }

    public function isSigned(): bool
    {
        foreach ($this->signatures as $signature) {
            if (is_array($signature) && ! empty($signature['value'])) {
                return true;
            }
        }

        return false;
    }

    /** كلاس immutable، فأي تعديل بيرجع نسخة جديدة مش بيلمس الأصل. */
    public function withSignature(array $signature): self
    {
        $signatures = $this->signatures;
        $signatures[] = $signature;

        return new self(
            $this->issuer,
            $this->receiver,
            $this->documentType,
            $this->documentTypeVersion,
            $this->dateTimeIssued,
            $this->invoiceLines,
            $this->totalSalesAmount,
            $this->netAmount,
            $this->totalAmount,
            $this->totalDiscountAmount,
            $this->extraDiscountAmount,
            $this->totalItemsDiscountAmount,
            $this->taxTotals,
            $this->internalID,
            $this->taxpayerActivityCode,
            $this->purchaseOrderReference,
            $this->purchaseOrderDescription,
            $this->salesOrderReference,
            $this->salesOrderDescription,
            $this->proformaInvoiceNumber,
            $this->payment,
            $this->delivery,
            $signatures,
        );
    }

    /**
     * الحد الأدنى اللي ETA مش هتقبل أقل منه.
     *
     * بنرمي هنا بدري، أحسن من ما نبعت ونستنى الرفض وندور في رسالة الخطأ.
     */
    public function validate(): void
    {
        if (trim($this->issuer->id) === '') {
            throw InvalidDocumentException::missingField('issuer.id');
        }

        if (trim($this->receiver->id) === '') {
            throw InvalidDocumentException::missingField('receiver.id');
        }

        if (trim($this->documentTypeVersion) === '') {
            throw InvalidDocumentException::missingField('documentTypeVersion');
        }

        if ($this->dateTimeIssued === '' || $this->dateTimeIssued === null) {
            throw InvalidDocumentException::missingField('dateTimeIssued');
        }

        if ($this->invoiceLines === []) {
            throw InvalidDocumentException::emptyLines();
        }

        if ($this->totalSalesAmount === null) {
            throw InvalidDocumentException::missingField('totalSalesAmount');
        }

        if ($this->netAmount === null) {
            throw InvalidDocumentException::missingField('netAmount');
        }

        if ($this->totalAmount === null) {
            throw InvalidDocumentException::missingField('totalAmount');
        }
    }

    public function toArray(): array
    {
        $this->validate();

        $data = [
            'issuer' => $this->issuer->toArray(),
            'receiver' => $this->receiver->toArray(),
            'documentType' => $this->documentType instanceof DocumentType ? $this->documentType->value : $this->documentType,
            'documentTypeVersion' => $this->documentTypeVersion,
            'dateTimeIssued' => $this->dateTimeIssued instanceof DateTimeInterface
                ? $this->dateTimeIssued->format('Y-m-d\TH:i:s\Z')
                : $this->dateTimeIssued,
            'taxpayerActivityCode' => $this->taxpayerActivityCode,
            'internalID' => $this->internalID,
            'purchaseOrderReference' => $this->purchaseOrderReference,
            'purchaseOrderDescription' => $this->purchaseOrderDescription,
            'salesOrderReference' => $this->salesOrderReference,
            'salesOrderDescription' => $this->salesOrderDescription,
            'proformaInvoiceNumber' => $this->proformaInvoiceNumber,
            'payment' => $this->payment?->toArray(),
            'delivery' => $this->delivery?->toArray(),
            'invoiceLines' => array_map(
                static fn (InvoiceLine $line): array => $line->toArray(),
                $this->invoiceLines
            ),
            'totalDiscountAmount' => $this->totalDiscountAmount,
            'totalSalesAmount' => $this->totalSalesAmount,
            'netAmount' => $this->netAmount,
            'taxTotals' => array_map(
                static fn (TaxTotal $tax): array => $tax->toArray(),
                $this->taxTotals
            ),
            'totalAmount' => $this->totalAmount,
            'extraDiscountAmount' => $this->extraDiscountAmount,
            'totalItemsDiscountAmount' => $this->totalItemsDiscountAmount,
            'signatures' => $this->signatures,
        ];

        // الحقول الفاضية بتتشال هنا، لأن ETA بترفض null و "" في نفس المكان
        return array_filter(
            $data,
            static fn ($value) => $value !== null && $value !== '' && $value !== []
        );
    }
}
