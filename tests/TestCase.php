<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi\Tests;

use AhmedNour\WhatsAppCloudApi\WhatsAppCloudApiServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [WhatsAppCloudApiServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('whatsapp-cloud-api.api_token', 'test-token');
        $app['config']->set('whatsapp-cloud-api.phone_number_id', '123456789');
        $app['config']->set('whatsapp-cloud-api.business_account_id', '987654321');
        $app['config']->set('whatsapp-cloud-api.api_url', 'https://graph.facebook.com/v21.0');
    }
}
