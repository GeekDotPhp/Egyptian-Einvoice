<?php

declare(strict_types=1);

namespace QemaIt\EgyptianEInvoice;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;
use QemaIt\EgyptianEInvoice\Auth\TokenManager;
use QemaIt\EgyptianEInvoice\Enums\Environment;
use QemaIt\EgyptianEInvoice\Http\EtaHttpClient;

/**
 * تسجيل المكتبة في لارافيل.
 *
 * الكلاسات كلها singletons عن قصد: التوكن والكونفيج واللوجر مش حاجة تتكرير
 * مع كل request.
 */
final class EgyptianEInvoiceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/egyptian-einvoice.php', 'egyptian-einvoice');

        $this->app->singleton(TokenManager::class, function (Application $app): TokenManager {
            $config = (array) $app['config']->get('egyptian-einvoice', []);
            $store = $config['cache']['store'] ?? null;

            return new TokenManager(
                $app['cache']->store($store),
                $config,
                $this->logger($app, $config),
            );
        });

        $this->app->singleton(EgyptianEInvoice::class, function (Application $app): EgyptianEInvoice {
            $config = (array) $app['config']->get('egyptian-einvoice', []);

            $client = new EtaHttpClient(
                $app->make(TokenManager::class),
                Environment::fromConfig($config['environment'] ?? null),
                $config,
                $this->logger($app, $config),
            );

            return new EgyptianEInvoice(
                $client,
                $app->make(TokenManager::class),
                $config,
                $app,
            );
        });

        $this->app->alias(EgyptianEInvoice::class, 'egyptian-einvoice');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/egyptian-einvoice.php' => $this->app->configPath('egyptian-einvoice.php'),
            ], 'egyptian-einvoice-config');
        }

        $this->registerPingRoute();
    }

    /**
     * راوت PUT /ping اللي المصلحة بتنده عليه وقت تسجيل النظام.
     * مقفول افتراضيًا، ومش كل مشروع محتاجه، فبيتفتح من الإعدادات.
     */
    private function registerPingRoute(): void
    {
        $config = (array) $this->app['config']->get('egyptian-einvoice.routes.ping', []);

        if (! ($config['enabled'] ?? false)) {
            return;
        }

        $path = (string) ($config['path'] ?? 'eta/ping');
        $middleware = (array) ($config['middleware'] ?? []);

        Route::middleware($middleware)->put($path, static function () {
            return response('Pong', 200)->header('Content-Type', 'text/plain');
        });
    }

    /**
     * بنرجّع null لو اللوج مقفول، عشان TokenManager و EtaHttpClient يبقوا
     * blind logging من غير ما كل واحد يعمل check لوحده.
     */
    private function logger(Application $app, array $config): ?LoggerInterface
    {
        if (! ($config['logging']['enabled'] ?? false)) {
            return null;
        }

        if (! $app->bound('log')) {
            return null;
        }

        $logger = $app->make('log');
        $channel = $config['logging']['channel'] ?? null;

        if ($logger instanceof \Illuminate\Log\LogManager && is_string($channel) && $channel !== '') {
            return $logger->channel($channel);
        }

        return $logger instanceof LoggerInterface ? $logger : null;
    }
}
