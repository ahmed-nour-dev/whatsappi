<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

use Illuminate\Support\ServiceProvider;

final class WhatsAppCloudApiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/whatsapp-cloud-api.php', 'whatsapp-cloud-api');

        $this->app->singleton(CloudApiClient::class);
        $this->app->singleton(AccountService::class);
        $this->app->singleton(AnalyticsService::class);
        $this->app->singleton(BlockUserService::class);
        $this->app->singleton(BusinessProfileService::class);
        $this->app->singleton(CommerceService::class);
        $this->app->singleton(FlowService::class);
        $this->app->singleton(MediaService::class);
        $this->app->singleton(MessageService::class);
        $this->app->singleton(PhoneNumberService::class);
        $this->app->singleton(QrCodeService::class);
        $this->app->singleton(TemplateService::class);
        $this->app->singleton(WebhookVerifier::class);
        $this->app->singleton(WhatsAppService::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/whatsapp-cloud-api.php' => $this->app->configPath('whatsapp-cloud-api.php'),
            ], 'whatsapp-cloud-api-config');
        }
    }
}
