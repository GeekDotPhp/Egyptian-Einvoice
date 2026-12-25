<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice\Http;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Psr\Log\LoggerInterface;
use QemaIt\EgyptianEInvoice\Auth\TokenManager;
use QemaIt\EgyptianEInvoice\Enums\Environment;
use QemaIt\EgyptianEInvoice\Exceptions\AuthenticationException;
use QemaIt\EgyptianEInvoice\Exceptions\DocumentNotFoundException;
use QemaIt\EgyptianEInvoice\Exceptions\RequestException;
use QemaIt\EgyptianEInvoice\Exceptions\ValidationException;
use QemaIt\EgyptianEInvoice\Support\Redactor;

/**
 * كل الطلبات بتعدي من هنا.
 *
 * السبب إن كله في مكان واحد: التوكن، الـ retry، وتحويل ردود ETA لاستثناءات
 * مفهومة. ولأن اللوج بيتكتب هنا كمان، ضمانة إن مفيش سر بيتسجل بتفضل في
 * مكان واحد بدل ما تتكرر في كل endpoint.
 */
final class EtaHttpClient
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly TokenManager $tokens,
        private readonly Environment $environment,
        private readonly array $config,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function get(string $path, array $query = []): array
    {
        $result = $this->send('GET', $path, [], $query);

        return $result;
    }

    public function post(string $path, array $payload = []): array
    {
        $result = $this->send('POST', $path, $payload);

        return $result;
    }

    public function put(string $path, array $payload = []): array
    {
        $result = $this->send('PUT', $path, $payload);

        return $result;
    }

    /** الملف نفسه (PDF مثلاً) كنص خام، من غير json_decode. */
    public function raw(string $path, array $query = []): string
    {
        return (string) $this->send('GET', $path, [], $query, raw: true);
    }

    public function baseUrl(): string
    {
        return rtrim((string) ($this->config['api_url'] ?? '') ?: $this->environment->apiUrl(), '/');
    }

    private function send(string $method, string $path, array $payload = [], array $query = [], bool $raw = false): mixed
    {
        $attempts = max(1, (int) ($this->config['retry']['times'] ?? 3));
        $delayMs = max(0, (int) ($this->config['retry']['delay_ms'] ?? 200));
        $multiplier = max(1.0, (float) ($this->config['retry']['multiplier'] ?? 2.0));
        $retryOn = (array) ($this->config['retry']['statuses'] ?? [429, 500, 502, 503, 504]);

        $attempt = 0;
        $authRetried = false;

        while (true) {
            $attempt++;

            $this->logRequest($method, $path, $payload, $query);

            try {
                $response = $this->request($method, $path, $payload, $query);
            } catch (ConnectionException $e) {
                $this->logLine('warning', 'ETA: فشل الاتصال', [
                    'method' => $method,
                    'url' => $this->baseUrl().$path,
                    'attempt' => $attempt,
                    'error' => $e->getMessage(),
                ]);

                if ($attempt >= $attempts) {
                    throw RequestException::connectionFailed($this->baseUrl().$path, $e);
                }

                $this->waitBeforeRetry($delayMs, $multiplier, $attempt);

                continue;
            }

            $this->logResponse($method, $path, $response);

            $status = $response->status();

            // 401 يعني التوكن خلص أو اتشال. بنجدد ونحاول تاني مرة واحدة بس،
            // عشان لو الإعدادات نفسها غلط منلفش في حلقة.
            if ($status === 401 && ! $authRetried) {
                $authRetried = true;
                $this->tokens->refresh();

                continue;
            }

            if (in_array($status, $retryOn, true) && $attempt < $attempts) {
                $this->waitBeforeRetry($delayMs, $multiplier, $attempt);

                continue;
            }

            return $this->handle($path, $response, $raw);
        }
    }

    private function request(string $method, string $path, array $payload, array $query): Response
    {
        $pending = Http::baseUrl($this->baseUrl())
            ->withToken($this->tokens->token()->value)
            ->acceptJson()
            ->asJson()
            ->timeout((int) ($this->config['timeout'] ?? 30))
            ->connectTimeout((int) ($this->config['connect_timeout'] ?? 10));

        return match (strtoupper($method)) {
            'GET' => $pending->get($path, $query),
            'POST' => $pending->post($path, $payload),
            'PUT' => $pending->put($path, $payload),
            'DELETE' => $pending->delete($path, $payload),
            default => throw RequestException::unsupportedMethod($method),
        };
    }

    /**
     * بنحوّل الرد لاستثناء مناسب قبل ما نرجعه، عشان المستدعي ميعملش
     * if على status في كل مكان.
     */
    private function handle(string $path, Response $response, bool $raw): mixed
    {
        $status = $response->status();
        $url = $this->baseUrl().$path;
        $body = $response->body();

        if ($status >= 200 && $status < 300) {
            if ($raw) {
                return $body;
            }

            // بعض المسارات بترجع 200 بجسم فاضي (زي تغيير الحالة)
            if (trim($body) === '') {
                return [];
            }

            $decoded = json_decode($body, true);

            if (! is_array($decoded)) {
                throw RequestException::unexpectedResponse($url, $status, Redactor::truncate($body));
            }

            return $decoded;
        }

        $decoded = json_decode($body, true);
        $errors = [];

        if (is_array($decoded)) {
            $errors = is_array($decoded['errors'] ?? null) ? $decoded['errors'] : $decoded;
        }

        $short = Redactor::truncate($body);

        if ($status === 401) {
            throw AuthenticationException::unauthorized($url, $short);
        }

        if ($status === 403) {
            throw AuthenticationException::forbidden($url, $short);
        }

        if ($status === 404) {
            throw DocumentNotFoundException::forUrl($url, $short);
        }

        if (in_array($status, [400, 409, 422], true)) {
            throw ValidationException::fromResponse($status, $errors, $short);
        }

        if ($status === 429) {
            throw RequestException::rateLimited($url);
        }

        throw RequestException::serverError($url, $status, $short);
    }

    private function waitBeforeRetry(int $delayMs, float $multiplier, int $attempt): void
    {
        if ($delayMs <= 0) {
            return;
        }

        $delay = (int) round($delayMs * ($multiplier ** max(0, $attempt - 1)));

        usleep($delay * 1000);
    }

    private function logRequest(string $method, string $path, array $payload, array $query): void
    {
        $this->logLine('debug', 'ETA: طلب', [
            'method' => $method,
            'url' => $this->baseUrl().$path,
            'query' => Redactor::redact($query),
            'payload' => Redactor::redact($payload),
        ]);
    }

    private function logResponse(string $method, string $path, Response $response): void
    {
        $this->logLine('debug', 'ETA: رد', [
            'method' => $method,
            'url' => $this->baseUrl().$path,
            'status' => $response->status(),
            'body' => Redactor::truncate($response->body(), (int) ($this->config['logging']['max_body_length'] ?? 2000)),
        ]);
    }

    private function logLine(string $level, string $message, array $context): void
    {
        if ($this->logger === null || ! ($this->config['logging']['enabled'] ?? false)) {
            return;
        }

        $this->logger->log($level, $message, $context);
    }
}
