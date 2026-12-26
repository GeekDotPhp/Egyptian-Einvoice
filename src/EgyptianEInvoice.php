<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice;

use Illuminate\Contracts\Container\Container;
use QemaIt\EgyptianEInvoice\Auth\AccessToken;
use QemaIt\EgyptianEInvoice\Auth\TokenManager;
use QemaIt\EgyptianEInvoice\Contracts\DocumentSigner;
use QemaIt\EgyptianEInvoice\Dto\Document;
use QemaIt\EgyptianEInvoice\Dto\Receipt;
use QemaIt\EgyptianEInvoice\Enums\DocumentState;
use QemaIt\EgyptianEInvoice\Enums\Environment;
use QemaIt\EgyptianEInvoice\Exceptions\ConfigurationException;
use QemaIt\EgyptianEInvoice\Exceptions\DocumentStateException;
use QemaIt\EgyptianEInvoice\Exceptions\InvalidDocumentException;
use QemaIt\EgyptianEInvoice\Exceptions\SigningException;
use QemaIt\EgyptianEInvoice\Exceptions\SubmissionException;
use QemaIt\EgyptianEInvoice\Http\EtaHttpClient;
use QemaIt\EgyptianEInvoice\Responses\DocumentStateResponse;
use QemaIt\EgyptianEInvoice\Responses\SubmissionResponse;
use QemaIt\EgyptianEInvoice\Signing\NullSigner;
use QemaIt\EgyptianEInvoice\Support\Query;

/**
 * نقطة الدخول الرئيسية.
 *
 * أغلب الدوال بترجع رد ETA كمصفوفة زي ما جاي بالحرف. كل endpoint عنده شكل
 * مختلف، وعمل DTO لكل واحد شغل ملهوش لازمة على العميل. الاستثناء اللي شكل
 * رده مهم فعلاً (الإرسال وتغيير الحالة) بقى Response object.
 */
final class EgyptianEInvoice
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly EtaHttpClient $client,
        private readonly TokenManager $tokens,
        private readonly array $config,
        private readonly ?Container $container = null,
    ) {
    }

    public function environment(): Environment
    {
        return Environment::fromConfig($this->config['environment'] ?? null);
    }

    public function token(bool $forceRefresh = false): AccessToken
    {
        return $this->tokens->token($forceRefresh);
    }

    public function refreshToken(): AccessToken
    {
        return $this->tokens->refresh();
    }

    /**
     * الرد اللي المصلحة بتستناه من الـ ERP وقت التسجيل.
     * اعملك راوت PUT وارجع ده زي ما هو.
     */
    public function ping(): string
    {
        return 'Pong';
    }

    public function checkConnection(): bool
    {
        // أرخص طلب محتاج توكن. رجع من غير استثناء يبقى الإعدادات ماشية
        $this->client->get('/api/v1/documenttypes');

        return true;
    }

    // --- إرسال المستندات ---

    /**
     * المسار الخام: بيبعت المستندات زي ما هي من غير أي لمس.
     * التوقيع هنا مسؤوليتك انت.
     */
    public function submitDocuments(array $documents): SubmissionResponse
    {
        if ($documents === []) {
            throw SubmissionException::noDocuments();
        }

        $documents = array_values($documents);

        return SubmissionResponse::fromArray($this->client->post('/api/v1/documentsubmissions', [
            'documents' => $documents,
            'documentCount' => count($documents),
        ]));
    }

    /**
     * مستند واحد عبر الـ DTO، وبيوقّعه لو مش موقّع.
     */
    public function submitDocument(Document|array $document, ?DocumentSigner $signer = null): SubmissionResponse
    {
        if ($document instanceof Document) {
            $payload = $document->toArray();

            if (! $document->isSigned()) {
                $payload = $this->signDocument($payload, $signer);
            }
        } else {
            $payload = $document;
        }

        return $this->submitDocuments([$payload]);
    }

    // --- إلغاء ورفض ---

    public function cancelDocument(string $uuid, string $reason): DocumentStateResponse
    {
        return $this->changeState($uuid, DocumentState::Cancelled, $reason);
    }

    public function rejectDocument(string $uuid, string $reason): DocumentStateResponse
    {
        return $this->changeState($uuid, DocumentState::Rejected, $reason);
    }

    public function declineCancelation(string $uuid, string $reason): DocumentStateResponse
    {
        return $this->decline($uuid, 'cancelation', $reason);
    }

    public function declineRejection(string $uuid, string $reason): DocumentStateResponse
    {
        return $this->decline($uuid, 'rejection', $reason);
    }

    // --- قراءة وبحث ---

    /**
     * الفلاتر المتاحة: pageNo, pageSize, submissionDateFrom, submissionDateTo,
     * issueDateFrom, issueDateTo, direction, status, documentType,
     * receiverType, receiverId, issuerType, issuerId.
     */
    public function recentDocuments(array $filters = []): array
    {
        return $this->client->get('/api/v1.0/documents/recent', Query::normalize($filters));
    }

    /**
     * نفس فلاتر recentDocuments، وكمان uuid و internalID
     * و continuationToken لو بتلف على صفحات.
     */
    public function searchDocuments(array $filters = []): array
    {
        return $this->client->get('/api/v1.0/documents/search', Query::normalize($filters));
    }

    public function documentRaw(string $uuid): string
    {
        return $this->client->raw('/api/v1/documents/'.rawurlencode($uuid).'/raw');
    }

    public function documentDetails(string $uuid): array
    {
        return $this->client->get('/api/v1/documents/'.rawurlencode($uuid).'/details');
    }

    public function documentPdf(string $uuid): string
    {
        return $this->client->raw('/api/v1/documents/'.rawurlencode($uuid).'/pdf');
    }

    public function submission(string $submissionUuid, int $pageSize = 1): array
    {
        return $this->client->get('/api/v1.0/documentSubmissions/'.rawurlencode($submissionUuid), [
            'PageSize' => $pageSize,
        ]);
    }

    public function documentTypes(): array
    {
        return $this->client->get('/api/v1/documenttypes');
    }

    public function documentType(string $documentTypeId): array
    {
        return $this->client->get('/api/v1/documenttypes/'.rawurlencode($documentTypeId));
    }

    public function documentTypeVersion(string $documentTypeId, string $versionId): array
    {
        return $this->client->get(
            '/api/v1/documenttypes/'.rawurlencode($documentTypeId).'/versions/'.rawurlencode($versionId)
        );
    }

    public function notifications(array $filters = []): array
    {
        return $this->client->get('/api/v1/notifications/taxpayer', Query::normalize($filters));
    }

    // --- أكواد EGS / GS1 ---

    public function createEgsCodes(array $items): array
    {
        if ($items === []) {
            throw InvalidDocumentException::emptyList('items');
        }

        return $this->client->post('/api/v1.0/codetypes/requests/codes', ['items' => array_values($items)]);
    }

    public function myCodeRequests(array $filters = []): array
    {
        return $this->client->get('/api/v1.0/codetypes/requests/my', Query::normalize($filters));
    }

    public function requestCodeReuse(array $payload): array
    {
        return $this->client->put('/api/v1.0/codetypes/requests/codeusages', $payload);
    }

    public function publishedCodes(string $codeType, array $filters = []): array
    {
        return $this->client->get(
            '/api/v1.0/codetypes/'.rawurlencode($codeType).'/codes',
            Query::normalize($filters)
        );
    }

    public function codeDetails(string $codeType, string $itemCode): array
    {
        return $this->client->get(
            '/api/v1.0/codetypes/'.rawurlencode($codeType).'/codes/'.rawurlencode($itemCode)
        );
    }

    public function updateCodeUsage(string $codeUsageRequestId, array $payload): array
    {
        return $this->client->put(
            '/api/v1.0/codetypes/requests/codes/'.rawurlencode($codeUsageRequestId),
            $payload
        );
    }

    public function updateCode(string $codeType, string $itemCode, array $payload): array
    {
        return $this->client->put(
            '/api/v1.0/codetypes/'.rawurlencode($codeType).'/codes/'.rawurlencode($itemCode),
            $payload
        );
    }

    // --- الإيصال الإلكتروني ---

    public function submitReceipts(array $receipts): array
    {
        if ($receipts === []) {
            throw SubmissionException::noDocuments();
        }

        return $this->client->post('/api/v1/receiptsubmissions', ['receipts' => array_values($receipts)]);
    }

    public function submitReceipt(Receipt|array $receipt): array
    {
        $payload = $receipt instanceof Receipt ? $receipt->toArray() : $receipt;

        return $this->submitReceipts([$payload]);
    }

    public function receiptDetails(string $uuid): array
    {
        return $this->client->get('/api/v1/receipts/'.rawurlencode($uuid).'/details');
    }

    public function receiptRaw(string $uuid): string
    {
        return $this->client->raw('/api/v1/receipts/'.rawurlencode($uuid).'/raw');
    }

    public function searchReceipts(array $filters = []): array
    {
        return $this->client->get('/api/v1/receipts/search', Query::normalize($filters));
    }

    public function recentReceipts(array $filters = []): array
    {
        return $this->client->get('/api/v1/receipts/recent', Query::normalize($filters));
    }

    public function receiptSubmission(string $submissionUuid, array $filters = []): array
    {
        return $this->client->get(
            '/api/v1/receiptsubmissions/'.rawurlencode($submissionUuid).'/details',
            Query::normalize($filters)
        );
    }

    /**
     * الـ signer اللي في الإعدادات. بنجيبه من الكونتينر لو موجود عشان
     * ياخد الـ dependencies بتاعته، وإلا بنعمله new.
     */
    public function signer(): DocumentSigner
    {
        $class = $this->config['signer'] ?? NullSigner::class;

        if (! is_string($class) || $class === '') {
            throw ConfigurationException::invalid('signer', 'لازم تحط اسم كلاس.');
        }

        $signer = $this->container !== null ? $this->container->make($class) : new $class();

        if (! $signer instanceof DocumentSigner) {
            throw ConfigurationException::invalid(
                'signer',
                'الكلاس لازم يطبق QemaIt\EgyptianEInvoice\Contracts\DocumentSigner.'
            );
        }

        return $signer;
    }

    // --- داخلي ---

    private function changeState(string $uuid, DocumentState $state, string $reason): DocumentStateResponse
    {
        $uuid = trim($uuid);
        $reason = trim($reason);

        if ($uuid === '') {
            throw DocumentStateException::missingUuid($state->label());
        }

        if ($reason === '') {
            throw DocumentStateException::missingReason($state->label());
        }

        return DocumentStateResponse::fromArray($this->client->put(
            '/api/v1.0/documents/state/'.rawurlencode($uuid).'/state',
            ['status' => $state->value, 'reason' => $reason]
        ));
    }

    private function decline(string $uuid, string $kind, string $reason): DocumentStateResponse
    {
        $uuid = trim($uuid);
        $reason = trim($reason);

        if ($uuid === '') {
            throw DocumentStateException::missingUuid('رفض الطلب');
        }

        if ($reason === '') {
            throw DocumentStateException::missingReason('رفض الطلب');
        }

        return DocumentStateResponse::fromArray($this->client->put(
            '/api/v1.0/documents/state/'.rawurlencode($uuid).'/decline/'.$kind,
            ['reason' => $reason]
        ));
    }

    private function signDocument(array $payload, ?DocumentSigner $signer): array
    {
        $signer ??= $this->signer();
        $signature = $signer->sign($payload);

        if (! is_array($signature) || empty($signature['value'])) {
            throw SigningException::missingSignature();
        }

        $signatures = is_array($payload['signatures'] ?? null) ? $payload['signatures'] : [];
        $signatures[] = $signature;
        $payload['signatures'] = $signatures;

        return $payload;
    }
}
