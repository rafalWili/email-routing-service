<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\InfoObject;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('viewApiDocs', function (?\Illuminate\Contracts\Auth\Authenticatable $user = null): bool {
            return app()->environment('local');
        });

        Scramble::configure()
            ->withDocumentTransformers(function (OpenApi $openApi): void {
                $openApi->secure(
                    SecurityScheme::http('bearer', 'token')
                        ->as('bearerAuth')
                        ->setDescription('Optional. Required when ROUTING_API_TOKEN is configured.')
                );

                $openApi->info = InfoObject::make('Email Routing Service')
                    ->setVersion('1.0.0')
                    ->setDescription(<<<'MD'
Inteligentny router wiadomości (PoC). Agent AI (Ollama) klasyfikuje treść
i **wywołuje tool `send_email`** (function calling); PHP waliduje whitelistę i wysyła SMTP.

## Szybki start
1. `docker compose up -d --build`
2. `POST /api/v1/messages` (synchronicznie — na CPU poczekaj ~60–90 s)
3. Mailpit: http://127.0.0.1:8025

Skrypt (10 case'ów): `./scripts/test-routing.sh` / `.\scripts\test-routing.ps1`
MD);
            })
            ->expose(
                ui: fn (Router $router, $action) => $router->get('api/v1/docs', $action)->name('scramble.docs.ui'),
                document: fn (Router $router, $action) => $router->get('api/v1/docs.json', $action)->name('scramble.docs.document'),
            );
    }
}
