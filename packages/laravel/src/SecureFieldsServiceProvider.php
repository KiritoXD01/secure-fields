<?php

declare(strict_types=1);

namespace SecureFields\Laravel;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Http\GenericError;
use SecureFields\Laravel\Console\GenerateKeyCommand;
use SecureFields\Laravel\Http\Controllers\PublicKeyController;
use SecureFields\Laravel\Http\Middleware\DecryptSecureFields;

/**
 * Registers experimental Laravel configuration, bindings, routes, and middleware.
 *
 * The PHP core remains responsible for cryptography and payload validation.
 */
final class SecureFieldsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/secure-fields.php', 'secure-fields');

        $this->app->singleton(SecureFieldsManager::class, function ($app): SecureFieldsManager {
            /** @var array<string, mixed> $config */
            $config = $app->make('config')->get('secure-fields', []);

            return new SecureFieldsManager($config, $app->basePath());
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/secure-fields.php' => $this->app->configPath('secure-fields.php'),
            ], 'secure-fields-config');

            $this->commands([
                GenerateKeyCommand::class,
            ]);
        }

        $this->registerMiddleware();
        $this->registerRoutes();
        $this->registerExceptionRenderer();
    }

    private function registerMiddleware(): void
    {
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('secure-fields', DecryptSecureFields::class);
    }

    private function registerRoutes(): void
    {
        $routeConfig = $this->app->make('config')->get('secure-fields.routes.public_key', []);
        if (!is_array($routeConfig) || ($routeConfig['enabled'] ?? false) !== true) {
            return;
        }

        $path = $routeConfig['path'] ?? 'secure-fields/public-key';
        if (!is_string($path) || $path === '') {
            return;
        }

        $middleware = $routeConfig['middleware'] ?? [];
        if (!is_array($middleware)) {
            $middleware = [];
        }

        Route::get($path, PublicKeyController::class)->middleware($middleware);
    }

    private function registerExceptionRenderer(): void
    {
        $this->app->afterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if (!method_exists($handler, 'renderable')) {
                return;
            }

            $handler->renderable(function (InvalidPayloadException $exception): JsonResponse {
                unset($exception);

                return new JsonResponse(GenericError::payload(), GenericError::status());
            });
        });
    }
}
