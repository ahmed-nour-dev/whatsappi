<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

/**
 * Manages WhatsApp Business Accounts (WABAs), business portfolios and tokens.
 *
 * Wraps the account endpoints from the official "WhatsApp Cloud API"
 * Postman collection (Get Started, WABAs, Business Portfolio, Billing).
 */
class AccountService
{
    public function __construct(public readonly CloudApiClient $client) {}

    /**
     * Get the WhatsApp Business Account.
     *
     * @param  array<int, string>  $fields
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getWaba(?string $businessAccountId = null, array $fields = []): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('get WABA');
        }

        $query = $fields !== [] ? ['fields' => implode(',', $fields)] : [];

        return $this->client->get($accountId, $query);
    }

    /**
     * List WABAs owned by a business portfolio.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getOwnedWabas(string $businessId): array
    {
        return $this->client->get("{$businessId}/owned_whatsapp_business_accounts");
    }

    /**
     * List WABAs shared with (assigned to) a business portfolio.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getSharedWabas(string $businessId): array
    {
        return $this->client->get("{$businessId}/client_whatsapp_business_accounts");
    }

    /**
     * Subscribe the app to a WABA so webhook events are delivered.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function subscribeApp(?string $businessAccountId = null): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('subscribe app to WABA');
        }

        return $this->client->post("{$accountId}/subscribed_apps");
    }

    /**
     * Get a business portfolio (Meta Business) with the requested fields.
     *
     * @param  array<int, string>  $fields
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getBusinessPortfolio(string $businessId, array $fields = ['id', 'name', 'timezone_id']): array
    {
        return $this->client->get($businessId, ['fields' => implode(',', $fields)]);
    }

    /**
     * Get credit lines attached to a business portfolio (billing).
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getCreditLines(string $businessId): array
    {
        return $this->client->get("{$businessId}/extendedcredits");
    }

    /**
     * Inspect an access token (type, scopes, expiry) via the debug_token endpoint.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function debugToken(?string $inputToken = null): array
    {
        return $this->client->get('debug_token', [
            'input_token' => $inputToken ?? config('whatsapp-cloud-api.api_token'),
        ]);
    }
}
