<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Exceptions;

/** مشكلة في الإرسال نفسه: مفيش مستندات، أو الإرسال كله اترفض. */
final class SubmissionException extends EgyptianEInvoiceException
{
    public static function noDocuments(): self
    {
        return new self('مفيش أي مستند في الطلب. لازم تبعت مستند واحد على الأقل.');
    }

    public static function allRejected(string $submissionId, array $rejected): self
    {
        $reason = '';

        if (isset($rejected[0]['error']['message'])) {
            $reason = ' أول سبب: '.(string) $rejected[0]['error']['message'];
        }

        return new self(
            'كل المستندات اترفضت من مصلحة الضرائب (submission: '.$submissionId.').'.$reason,
            ['submission_id' => $submissionId, 'rejected' => $rejected]
        );
    }
}
