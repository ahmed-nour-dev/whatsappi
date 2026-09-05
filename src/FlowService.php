<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

/**
 * Manages WhatsApp Flows and endpoint encryption keys.
 *
 * Wraps the /{WABA-ID}/flows, /{Flow-ID} and whatsapp_business_encryption
 * endpoints from the official "WhatsApp Cloud API" Postman collection (Flows).
 */
class FlowService
{
    public function __construct(public readonly CloudApiClient $client) {}

    /**
     * Create a flow on the WhatsApp Business Account.
     *
     * @param  array<int, string>  $categories  e.g. ['LEAD_GENERATION'].
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function createFlow(string $name, array $categories, ?string $businessAccountId = null): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('create flow');
        }

        return $this->client->post("{$accountId}/flows", [
            'name' => $name,
            'categories' => array_values($categories),
        ]);
    }

    /**
     * Get a single flow with the requested fields.
     *
     * @param  array<int, string>  $fields
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getFlow(string $flowId, array $fields = ['id', 'name', 'categories', 'status', 'validation_errors', 'json_version']): array
    {
        return $this->client->get($flowId, ['fields' => implode(',', $fields)]);
    }

    /**
     * List all flows on the WhatsApp Business Account.
     *
     * @param  array<string, mixed>  $query
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getFlows(?string $businessAccountId = null, array $query = []): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('list flows');
        }

        return $this->client->get("{$accountId}/flows", $query);
    }

    /**
     * Get the preview URL of a flow.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getPreviewUrl(string $flowId): array
    {
        return $this->client->get($flowId, ['fields' => 'preview.invalidate(false)']);
    }

    /**
     * Update flow metadata (name, categories, ...).
     *
     * @param  array<string, mixed>  $metadata
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function updateFlowMetadata(string $flowId, array $metadata): array
    {
        return $this->client->post($flowId, $metadata);
    }

    /**
     * Upload (replace) the Flow JSON asset of a flow.
     *
     * @param  string  $flowJson  Raw Flow JSON contents.
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function updateFlowJson(string $flowId, string $flowJson, string $name = 'flow.json', bool $validate = true): array
    {
        return $this->client->postMultipart("{$flowId}/assets", $flowJson, $name, 'application/json', [
            'name' => $name,
            'asset_type' => 'FLOW_JSON',
            'validate' => $validate ? 'true' : 'false',
        ]);
    }

    /**
     * Publish a draft flow so it can be sent to customers.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function publishFlow(string $flowId): array
    {
        return $this->client->post("{$flowId}/publish");
    }

    /**
     * Deprecate a published flow.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function deprecateFlow(string $flowId): array
    {
        return $this->client->post("{$flowId}/deprecate");
    }

    /**
     * Delete a flow.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function deleteFlow(string $flowId): array
    {
        return $this->client->delete($flowId);
    }

    /**
     * Migrate flows from another WABA into the current one.
     *
     * @param  array<int, string>  $sourceFlowIds
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function migrateFlows(string $sourceWabaId, array $sourceFlowIds, ?string $businessAccountId = null): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('migrate flows');
        }

        return $this->client->post("{$accountId}/migrate_flows", [
            'source_waba_id' => $sourceWabaId,
            'source_flow_ids' => array_values($sourceFlowIds),
        ]);
    }

    /**
     * Set the endpoint encryption public key for the phone number.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function setEncryptionPublicKey(string $publicKey, ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('set encryption public key');
        }

        return $this->client->post("{$phoneNumberId}/whatsapp_business_encryption", [
            'business_public_key' => $publicKey,
        ]);
    }

    /**
     * Get the endpoint encryption public key of the phone number.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getEncryptionPublicKey(?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('get encryption public key');
        }

        return $this->client->get("{$phoneNumberId}/whatsapp_business_encryption");
    }

    /**
     * Get an endpoint metric for a flow (request counts, errors, latency, ...).
     *
     * @param  string  $metricName  e.g. ENDPOINT_REQUEST_COUNT, ENDPOINT_REQUEST_ERROR,
     *                              ENDPOINT_REQUEST_ERROR_RATE, ENDPOINT_REQUEST_LATENCY_SECONDS_CEIL,
     *                              ENDPOINT_AVAILABILITY.
     * @param  string  $granularity  DAY or LIFETIME.
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getFlowMetric(string $flowId, string $metricName, string $granularity = 'DAY', ?string $since = null, ?string $until = null): array
    {
        $fields = "metric.name({$metricName}).granularity({$granularity})";

        if ($since !== null) {
            $fields .= ".since({$since})";
        }

        if ($until !== null) {
            $fields .= ".until({$until})";
        }

        return $this->client->get($flowId, ['fields' => $fields]);
    }
}
