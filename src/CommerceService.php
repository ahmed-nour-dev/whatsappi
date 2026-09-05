<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

/**
 * Manages WhatsApp commerce settings (cart and catalog visibility).
 *
 * Wraps the /{Phone-Number-ID}/whatsapp_commerce_settings endpoints from
 * the official "WhatsApp Cloud API" Postman collection (Commerce Settings).
 */
class CommerceService
{
    public function __construct(public readonly CloudApiClient $client) {}

    /**
     * Get the commerce settings of the phone number.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getCommerceSettings(?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('get commerce settings');
        }

        return $this->client->get("{$phoneNumberId}/whatsapp_commerce_settings");
    }

    /**
     * Enable or disable the shopping cart and catalog visibility.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function updateCommerceSettings(bool $isCartEnabled, bool $isCatalogVisible, ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('update commerce settings');
        }

        return $this->client->post("{$phoneNumberId}/whatsapp_commerce_settings", [
            'is_cart_enabled' => $isCartEnabled,
            'is_catalog_visible' => $isCatalogVisible,
        ]);
    }
}
