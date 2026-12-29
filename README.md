# EgyptianEInvoice

مكتبة Laravel للتكامل مع منظومة الفاتورة الإلكترونية والإيصال الإلكتروني بتاعة مصلحة الضرائب المصرية (ETA).

`qema-it/egyptian-einvoice` · namespace `QemaIt\EgyptianEInvoice` · رخصة MIT

Laravel package for the Egyptian Tax Authority (ETA) eInvoicing & eReceipt APIs. PHP 8.1+, Laravel 10/11/12.

التوثيق الرسمي اللي اتبنت عليه: <https://sdk.invoicing.eta.gov.eg/>

> **قبل ما تستخدمها في شغل حقيقي:** الكود ده اتبنى على التوثيق الرسمي ومجموعة Postman بتاعة المصلحة، والاختبارات كلها HTTP fakes. **ما اتجربش على الساندبوكس ولا على الإنتاج**، لأن ده محتاج client id/secret وشهادة توقيع. خده كنقطة بداية كويسة، وجرّبه بنفسك على preprod الأول.

## التركيب

```bash
composer require qema-it/egyptian-einvoice
```

لارافيل بيسجل الـ provider والـ facade لوحده. لو عندك إصدار قديم أو مسجل يدوي، ضيف في `config/app.php`:

```php
'providers' => [
    QemaIt\EgyptianEInvoice\EgyptianEInvoiceServiceProvider::class,
],

'aliases' => [
    'EgyptianEInvoice' => QemaIt\EgyptianEInvoice\Facades\EgyptianEInvoice::class,
],
```

ولو عايز تعدل على الإعدادات، انشرها:

```bash
php artisan vendor:publish --tag=egyptian-einvoice-config
```

## الإعداد

```dotenv
# preprod = الاختبار، production = الحقيقي
ETA_ENVIRONMENT=preprod

# من بوابة التسجيل profile.eta.gov.eg
ETA_CLIENT_ID=
ETA_CLIENT_SECRET=
ETA_SCOPE=InvoicingAPI

# اختياري: لو عايز تحدد الروابط بنفسك
# ETA_IDENTITY_URL=
# ETA_API_URL=

ETA_TIMEOUT=30
ETA_CONNECT_TIMEOUT=10

# إعادة المحاولة (التأخير بيبدأ بـ 200ms وبيتضرب في 2 كل محاولة)
ETA_RETRY_TIMES=3
ETA_RETRY_DELAY_MS=200
ETA_RETRY_MULTIPLIER=2

# التوكن بيتخزن في الكاش ده، وبيتجدد قبل ما يخلص بـ 60 ثانية
# ETA_CACHE_STORE=
ETA_CACHE_PREFIX=egyptian-einvoice
ETA_TOKEN_SAFETY_MARGIN=60

# اللوج (الأسرار بتتشال منه تلقائيًا)
ETA_LOG_ENABLED=false
# ETA_LOG_CHANNEL=
# ETA_LOG_LEVEL=info

# كلاس التوقيع، شوف قسم التوقيع الرقمي تحت
# ETA_SIGNER=App\Services\MyEtaSigner::class

# راوت الـ ping اللي المصلحة بتنده عليه وقت التسجيل
ETA_PING_ROUTE_ENABLED=false
ETA_PING_ROUTE_PATH=eta/ping
```

الروابط الرسمية بتتحدد لوحدها حسب `ETA_ENVIRONMENT`:

| البيئة | الهوية | الـ API |
| --- | --- | --- |
| preprod | `https://id.preprod.eta.gov.eg` | `https://api.preprod.invoicing.eta.gov.eg` |
| production | `https://id.eta.gov.eg` | `https://api.invoicing.eta.gov.eg` |

في preprod المصلحة بتستخدم شهادة جذر داخلية، فلازم تركّب الـ Root CA بتاعتها على السيرفر وإلا هتقابل خطأ SSL. ده مكتوب في الـ FAQ بتاعهم.

## إرسال فاتورة

```php
use QemaIt\EgyptianEInvoice\Dto\Address;
use QemaIt\EgyptianEInvoice\Dto\Document;
use QemaIt\EgyptianEInvoice\Dto\InvoiceLine;
use QemaIt\EgyptianEInvoice\Dto\Issuer;
use QemaIt\EgyptianEInvoice\Dto\Receiver;
use QemaIt\EgyptianEInvoice\Dto\TaxTotal;
use QemaIt\EgyptianEInvoice\Enums\DocumentType;
use QemaIt\EgyptianEInvoice\Enums\ItemType;
use QemaIt\EgyptianEInvoice\Facades\EgyptianEInvoice;

$document = new Document(
    issuer: new Issuer(
        id: '674859545',
        name: 'شركة قمة لتقنية المعلومات',
        address: new Address(
            governate: 'القاهرة',
            regionCity: 'مدينة نصر',
            street: 'شارع 15',
            buildingNumber: '40',
        ),
    ),
    receiver: new Receiver(
        id: '313717919',
        name: 'عميل تجريبي',
        address: new Address(governate: 'الجيزة', regionCity: 'الدقي'),
    ),
    documentType: DocumentType::Invoice,
    documentTypeVersion: '1.0',
    dateTimeIssued: now('UTC'),
    invoiceLines: [
        InvoiceLine::make(
            description: 'جهاز كمبيوتر',
            itemCode: 'EG-113317713-123456',
            itemType: ItemType::Egs,
            unitType: 'EA',
            quantity: 1,
            unitValue: 10000,
            taxableItems: [
                ['taxType' => 'T1', 'subType' => 'V001', 'rate' => 14],
            ],
        ),
    ],
    totalSalesAmount: 10000,
    netAmount: 10000,
    totalAmount: 11400,
    taxTotals: [new TaxTotal('T1', 1400)],
    internalID: 'INV-2026-0001',
);

$result = EgyptianEInvoice::submitDocument($document);

if ($result->fullyAccepted()) {
    $submissionId = $result->submissionId;
    $uuid = $result->accepted()[0]['uuid'] ?? null;
} else {
    // ETA بترجع 202 حتى لو فيه رفض، فمتعتبرش النجاح من الـ status
    $reason = $result->firstRejectionReason();
    $rejected = $result->rejected();
}
```

`submitDocument()` بتوقّع المستند لو مش موقّع، وبترمي `SigningException` لو مفيش signer متظبط.

لو المستند جاهز وموقّع من عندك، ابعت المصفوفة على طول:

```php
$result = EgyptianEInvoice::submitDocuments([$first, $second]);
```

## إلغاء ورفض

```php
EgyptianEInvoice::cancelDocument($uuid, 'فاتورة مكررة بالخطأ');
EgyptianEInvoice::rejectDocument($uuid, 'الكميات غير مطابقة');

// لو الطرف التاني طلب إلغاء أو رفض وانت مش موافق
EgyptianEInvoice::declineCancelation($uuid, 'الفاتورة صحيحة');
EgyptianEInvoice::declineRejection($uuid, 'سبب الرفض غير صحيح');
```

السبب مطلوب في الأربعة، ولو بعت فاضي هتاخد `DocumentStateException`.

## البحث والقراءة

```php
use QemaIt\EgyptianEInvoice\Enums\DocumentStatus;
use QemaIt\EgyptianEInvoice\Enums\DocumentType;

$recent = EgyptianEInvoice::recentDocuments([
    'pageNo' => 1,
    'pageSize' => 20,
    'documentType' => DocumentType::Invoice,
    'status' => DocumentStatus::Valid,
]);

$found = EgyptianEInvoice::searchDocuments([
    'issueDateFrom' => now()->subMonth(),
    'issueDateTo' => now(),
    'pageSize' => 50,
]);

$raw = EgyptianEInvoice::documentRaw($uuid);      // المستند زي ما اتبعت
$details = EgyptianEInvoice::documentDetails($uuid);
$pdf = EgyptianEInvoice::documentPdf($uuid);      // محتوى PDF خام، اكتبه في ملف
$submission = EgyptianEInvoice::submission($submissionId);
```

الفلاتر: `pageNo`, `pageSize`, `submissionDateFrom`, `submissionDateTo`, `issueDateFrom`, `issueDateTo`, `direction`, `status`, `documentType`, `receiverType`, `receiverId`, `issuerType`, `issuerId`، وفي البحث كمان `uuid`, `internalID`, `continuationToken`.

بتمرر `DateTimeInterface` أو الـ enums زي ما هي، والمكتبة بتحولهم للصيغة اللي ETA فاهماها وبتشيل القيم الفاضية قبل ما تبعت.

## أنواع المستندات والإشعارات

```php
$types = EgyptianEInvoice::documentTypes();
$type = EgyptianEInvoice::documentType('I');
$version = EgyptianEInvoice::documentTypeVersion('I', '1.0');

$notifications = EgyptianEInvoice::notifications(['pageNo' => 1, 'pageSize' => 20]);
```

## أكواد EGS / GS1

```php
$request = EgyptianEInvoice::createEgsCodes([
    [
        'codeType' => 'EGS',
        'parentCode' => '10000051',
        'itemCode' => 'EG-113317713-5598542',
        'codeName' => 'Test Code',
        'codeNameAr' => 'كود تجريبي',
        'requestReason' => 'كود خاص بالمنتج',
    ],
]);

$myRequests = EgyptianEInvoice::myCodeRequests(['Status' => 'Approved', 'Pn' => 1, 'Ps' => 10]);
$codes = EgyptianEInvoice::publishedCodes('EGS', ['Ps' => 10, 'Pn' => 1]);
$code = EgyptianEInvoice::codeDetails('EGS', 'EG-113317713-5598542');

EgyptianEInvoice::updateCodeUsage($requestId, $payload);
EgyptianEInvoice::updateCode('EGS', 'EG-113317713-5598542', $payload);
```

الحقول المطلوبة في طلب الكود بتختلف حسب نوع الكود ومستوى التصنيف، فالمكتبة بتبعت اللي انت حاططه بالظبط ومش بتخمّن حاجة نيابة عنك.

## الإيصال الإلكتروني

```php
use QemaIt\EgyptianEInvoice\Dto\Receipt;
use QemaIt\EgyptianEInvoice\Dto\ReceiptHeader;
use QemaIt\EgyptianEInvoice\Dto\ReceiptItem;
use QemaIt\EgyptianEInvoice\Dto\ReceiptSeller;
use QemaIt\EgyptianEInvoice\Enums\ReceiptType;
use Illuminate\Support\Str;

$receipt = new Receipt(
    header: new ReceiptHeader(
        dateTimeIssued: now('UTC'),
        receiptNumber: '1001',
        uuid: (string) Str::uuid(),
    ),
    receiptType: ReceiptType::Sale,
    typeVersion: '1.2',
    seller: new ReceiptSeller(
        rin: '674859545',
        companyTradeName: 'شركة قمة',
        branchCode: '0',
        branchAddress: new Address(governate: 'القاهرة'),
        deviceSerialNumber: 'POS-1',
        activityCode: '4620',
    ),
    itemData: [
        ReceiptItem::make('ساندوتش', '037000401629', ItemType::Gs1, 'EA', 2, 50, [
            ['taxType' => 'T1', 'subType' => 'V009', 'rate' => 14],
        ]),
    ],
    totalSales: 100,
    netAmount: 100,
    totalAmount: 114,
    paymentMethod: 'C',
    taxTotals: [new TaxTotal('T1', 14)],
);

$result = EgyptianEInvoice::submitReceipt($receipt);
```

والباقي: `receiptDetails($uuid)`, `receiptRaw($uuid)`, `searchReceipts($filters)`, `recentReceipts($filters)`, `receiptSubmission($submissionUuid, $filters)`.

## التوقيع الرقمي

التوقيع في منظومة الضرائب مش `openssl_sign` وخلاص. المستند بيتوقّع بشهادة معتمدة (USB token أو شهادة من جهة معتمدة) وبطريقة محددة بيقبلها النظام. عشان كده المكتبة مش بتدّعي إنها بتوقّع: سيبتلك interface تعمله انت.

```php
namespace App\Services;

use QemaIt\EgyptianEInvoice\Contracts\DocumentSigner;

class MyEtaSigner implements DocumentSigner
{
    public function sign(array $document): array
    {
        // هنا بتستخدم مكتبة/خدمة التوقيع بتاعتك مع الشهادة
        $signatureValue = $this->signWithMyCertificate($document);

        return [
            'signatureType' => 'I',
            'value' => $signatureValue,
        ];
    }
}
```

```dotenv
ETA_SIGNER=App\Services\MyEtaSigner::class
```

الافتراضي `NullSigner` بيرمي `SigningException` بتقولك إنك محتاج شهادة وكلاس توقيع. ده مقصود: أحسن من محاولة توقيع غلط ترجع لك رفض من المصلحة وانت مش عارف السبب.

## الأخطاء

كل الاستثناءات بترث من `QemaIt\EgyptianEInvoice\Exceptions\EgyptianEInvoiceException`، ورسايلها بالعربي، وكل واحد فيه `context()` بالرد الأصلي.

| الاستثناء | إمتى |
| --- | --- |
| `ConfigurationException` | إعداد ناقص أو غلط (client id / secret / environment) |
| `AuthenticationException` | فشل جلب التوكن، أو 401 / 403 من الـ API |
| `ValidationException` | المصلحة رفضت البيانات (400 / 409 / 422) - فيه `errors()` و `firstError()` |
| `DocumentNotFoundException` | المستند مش موجود (404) |
| `RequestException` | مشكلة اتصال، 429، أو خطأ سيرفر بعد ما المحاولات تخلص |
| `DocumentStateException` | إلغاء/رفض من غير uuid أو سبب |
| `SubmissionException` | إرسال فاضي أو كل المستندات مرفوضة |
| `InvalidDocumentException` | المستند ناقص قبل الإرسال |
| `SigningException` | مفيش signer أو التوقيع رجع فاضي |

```php
use QemaIt\EgyptianEInvoice\Exceptions\ValidationException;

try {
    EgyptianEInvoice::submitDocument($document);
} catch (ValidationException $e) {
    report($e);
    return back()->withErrors($e->errors());
}
```

## اللوج

```dotenv
ETA_LOG_ENABLED=true
ETA_LOG_LEVEL=debug
```

بيسجل الطلب والرد، وبيشيل `client_secret` و `access_token` وأي توقيع من أي بيانات بتتسجل، والردود الطويلة بتتقص. لو شغال على مشروع فيه بيانات عملاء، جرّبه مرة على `debug` وانت شايف اللوج قبل ما تسيبه شغال.

## الـ ping للـ ERP

وقت تسجيل النظام، المصلحة بتنده على `PUT /ping` عندك. شغّل الراوت من الإعدادات:

```dotenv
ETA_PING_ROUTE_ENABLED=true
```

أو اعمله بنفسك: `Route::put('/eta/ping', fn () => response('Pong', 200));`

## الاختبارات

```bash
composer install
vendor/bin/phpunit
```

55 اختبار و140 تأكيد، كلهم على HTTP fakes، مفيش أي طلب حقيقي على المصلحة.

## اللي لسه ناقص

- **مفيش تجربة حقيقية على ETA.** الاختبارات بتتحقق من المسارات والبارامترات وتحويل الأخطاء، مش من إن المصلحة هتقبل المستند.
- **التوقيع interface بس.** التنفيذ بيعتمد على الشهادة بتاعتك.
- **إشعارات الـ ERP مش مغطاة.** المكتبة بتقرأ إشعارات المصلحة (`notifications`)، لكن استقبال الإشعارات على السيرفر بتاعك و`Document Packages` لسه بره النطاق.
- **rate limiting مش موزع.** بنعيد المحاولة عند 429، بس مفيش توزيع للطلبات على أكتر من عملية.

## ادعم المكتبة | Support this package

المكتبة دي مجانية ومفتوحة المصدر برخصة MIT. الدعم بيساعد في التطوير المستمر، ومتابعة تغييرات API والتوثيق، وتجربة الإصدارات على preprod قبل نشرها.

This package is free and open source under the MIT license. Sponsorships help fund ongoing development, tracking ETA API and documentation changes, and preprod testing before releases.

[![Sponsor](https://img.shields.io/badge/Sponsor-GitHub%20Sponsors-ea4aaa?logo=githubsponsors&logoColor=white)](https://github.com/sponsors/GeekDotPhp)

النجمة على الريبو مجانية وبتساعد ناس أكتر تلاقي المكتبة: [⭐ Star](https://github.com/GeekDotPhp/Egyptian-Einvoice).

A star costs nothing and helps others find the package: [⭐ Star](https://github.com/GeekDotPhp/Egyptian-Einvoice).

دعم محلي من غير GitHub: InstaPay أو فودافون كاش على `01009857176`.

Local support without GitHub: InstaPay or Vodafone Cash at `01009857176`.

## الترخيص

MIT — شوف [LICENSE](LICENSE).
