<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Contracts;

/**
 * التوقيع الرقمي.
 *
 * المكتبة مش بتوقّع لوحدها ومش هتدّعي إنها بتعمل كده. التوقيع في منظومة
 * الضرائب محتاج شهادة معتمدة (USB token أو شهادة من جهة معتمدة) وخطوات
 * محددة. عشان كده سيبناه interface: انت بتحط الكلاس بتاعك في إعداد signer
 * والمكتبة بتنادي عليه قبل الإرسال.
 */
interface DocumentSigner
{
    /**
     * المطلوب ترجع الشكل اللي الـ API مستنيه:
     * ['signatureType' => 'I', 'value' => '...']
     *
     * @param  array<string, mixed>  $document  المستند كامل قبل الإرسال
     */
    public function sign(array $document): array;
}
