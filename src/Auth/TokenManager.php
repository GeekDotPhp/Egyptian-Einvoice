<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Auth;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Psr\Log\LoggerInterface;
use QemaIt\EgyptianEInvoice\Enums\Environment;
use QemaIt\EgyptianEInvoice\Exceptions\AuthenticationException;
use QemaIt\EgyptianEInvoice\Exceptions\ConfigurationException;
use QemaIt\EgyptianEInvoice\Support\Redactor;

/**
 * الـ access token بتاع المصلحة: بيجيبه مرة، يخزنه في الكاش، ويجدده لوحده.
 *
 * التوكن بيعيش ساعة تقريبًا، وطلبه في كل مرة بيضيع وقت وبيستهلك من حد الطلبات،
 * فالكاش هنا مش رفاهية.
 */
final class TokenManager
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly CacheRepository $cache,
        private readonly array $config,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function token(bool $forceRefresh = false): AccessToken
    {
        if (! $forceRefresh) {
            $cached = $this->cache->get($this->cacheKey());

            if (is_array($cached)) {
                $token = AccessToken::fromArray($cached);

                if (! $token->isExpired()) {
                    return $token;
                }
            }
        }

        return $this->requestToken();
    }

    public function refresh(): AccessToken
    {
        $this->forget();

        return $this->token(true);
    }

    public function forget(): void
    {
        $this->cache->forget($this->cacheKey());
    }

    /**
     * المفتاح فيه البيئة والـ client_id: على نفس السيرفر ممكن يكون فيه أكتر من
     * حساب أو أكتر من بيئة، ومينفعش توكن واحد يخدم الاتنين.
     */
    public function cacheKey(): string
    {
        $prefix = (string) ($this->config['cache']['prefix'] ?? 'egyptian-einvoice');
        $environment = (string) ($this->config['environment'] ?? 'preprod');
        $clientId = (string) ($this->config['client_id'] ?? '');

        return $prefix.':token:'.$environment.':'.sha1($clientId);
    }

    private function requestToken(): AccessToken
    {
        $clientId = trim((string) ($this->config['client_id'] ?? ''));
        $clientSecret = (string) ($this->config['client_secret'] ?? '');

        if ($clientId === '') {
            throw ConfigurationException::missing('client_id', 'ETA_CLIENT_ID');
        }

        if ($clientSecret === '') {
            throw ConfigurationException::missing('client_secret', 'ETA_CLIENT_SECRET');
        }

        $environment = Environment::fromConfig($this->config['environment'] ?? null);
        $identityUrl = rtrim((string) ($this->config['identity_url'] ?? '') ?: $environment->identityUrl(), '/');
        $endpoint = $identityUrl.'/connect/token';

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout((int) ($this->config['timeout'] ?? 30))
                ->connectTimeout((int) ($this->config['connect_timeout'] ?? 10))
                ->post($endpoint, [
                    'grant_type' => 'client_credentials',
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'scope' => (string) ($this->config['scope'] ?? 'InvoicingAPI'),
                ]);
        } catch (ConnectionException $e) {
            throw AuthenticationException::connectionFailed($endpoint, $e);
        }

        if (! $response->successful()) {
            throw AuthenticationException::tokenRequestFailed($response->status(), $response->body());
        }

        $data = $response->json();

        if (! is_array($data) || empty($data['access_token'])) {
            throw AuthenticationException::invalidTokenResponse($response->body());
        }

        $token = AccessToken::fromResponse($data);

        // بنقص من عمر الكاش هامش أمان، عشان التوكن ميتنتهيش في نص طلب
        $margin = (int) ($this->config['cache']['safety_margin'] ?? 60);
        $ttl = max(1, $token->remainingSeconds() - $margin);

        $this->cache->put($this->cacheKey(), $token->toArray(), $ttl);

        $this->logger?->log(
            (string) ($this->config['logging']['level'] ?? 'info'),
            'ETA: تم الحصول على access token جديد',
            Redactor::redact([
                'environment' => $environment->value,
                'endpoint' => $endpoint,
                'expires_in' => $data['expires_in'] ?? null,
                'scope' => $data['scope'] ?? null,
            ])
        );

        return $token;
    }
}
