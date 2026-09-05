<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

/**
 * Manages WhatsApp message templates via the Business Management API.
 *
 * Wraps the /{WABA-ID}/message_templates endpoints from the official
 * "WhatsApp Cloud API" Postman collection (Templates).
 */
class TemplateService
{
    public function __construct(public readonly CloudApiClient $client) {}

    /**
     * Get a template by its Meta template ID.
     *
     * @param  array<int, string>  $fields
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getTemplateById(string $templateId, array $fields = []): array
    {
        $query = $fields !== [] ? ['fields' => implode(',', $fields)] : [];

        return $this->client->get($templateId, $query);
    }

    /**
     * Get a template by its exact name.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getTemplateByName(string $name, ?string $businessAccountId = null): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('get template by name');
        }

        return $this->client->get("{$accountId}/message_templates", ['name' => $name]);
    }

    /**
     * List all templates on the WhatsApp Business Account.
     *
     * @param  array<string, mixed>  $query  Optional filters (limit, after, category, ...).
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getTemplates(array $query = [], ?string $businessAccountId = null): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('list templates');
        }

        return $this->client->get("{$accountId}/message_templates", $query);
    }

    /**
     * Get the message template namespace of the WhatsApp Business Account.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getNamespace(?string $businessAccountId = null): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('get template namespace');
        }

        return $this->client->get($accountId, ['fields' => 'message_template_namespace']);
    }

    /**
     * Create a message template (authentication, catalog, multi-product,
     * text/media/location headers, buttons, flows, ...).
     *
     * @param  array<int, array<string, mixed>>  $components  Template components per the Meta schema.
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function createTemplate(string $name, string $language, string $category, array $components, ?string $businessAccountId = null): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('create template');
        }

        return $this->client->post("{$accountId}/message_templates", [
            'name' => $name,
            'language' => $language,
            'category' => $category,
            'components' => $components,
        ]);
    }

    /**
     * Edit an existing template (components and/or category).
     *
     * @param  array<string, mixed>  $payload  Fields to update, e.g. ['components' => [...]].
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function editTemplate(string $templateId, array $payload): array
    {
        return $this->client->post($templateId, $payload);
    }

    /**
     * Whether a failed Meta response reports that a template with the same
     * name and language already exists (subcode 2388024).
     *
     * @param  array{success: bool, data: array<string, mixed>, error: string|null, status: int}  $result
     */
    public function isDuplicateLanguageError(array $result): bool
    {
        $error = $result['data']['error'] ?? [];

        return (int) ($error['error_subcode'] ?? 0) === 2388024
            || str_contains((string) ($result['error'] ?? ''), 'Content in this language already exists');
    }

    /**
     * Whether a failed Meta response reports the name+language pair is
     * locked mid-deletion (subcode 2388023) — new content in that language
     * is rejected for up to four weeks.
     *
     * @param  array{success: bool, data: array<string, mixed>, error: string|null, status: int}  $result
     */
    public function isLanguageDeletionError(array $result): bool
    {
        $error = $result['data']['error'] ?? [];

        return (int) ($error['error_subcode'] ?? 0) === 2388023
            || str_contains((string) ($result['error'] ?? ''), 'Message template language is being deleted');
    }

    /**
     * Whether a failed Meta response reports the submitted category does
     * not match the category Meta already associates with the existing
     * template (subcode 2388026) — Meta recategorizes templates (e.g.
     * UTILITY → MARKETING) during review.
     *
     * @param  array{success: bool, data: array<string, mixed>, error: string|null, status: int}  $result
     */
    public function isCategoryMismatchError(array $result): bool
    {
        $error = $result['data']['error'] ?? [];

        return (int) ($error['error_subcode'] ?? 0) === 2388026
            || str_contains((string) ($result['error'] ?? ''), "doesn't match the one that's already associated");
    }

    /**
     * Bump the version suffix of a template name: sample_request becomes
     * sample_request_v2, sample_request_v2 becomes sample_request_v3.
     */
    public function nextTemplateName(string $name): string
    {
        if (preg_match('/_v(\d+)$/', $name, $matches) === 1) {
            return preg_replace('/_v\d+$/', '_v'.((int) $matches[1] + 1), $name) ?? $name;
        }

        return $name.'_v2';
    }

    /**
     * Fetch the category Meta currently associates with a template.
     */
    public function getTemplateCategory(string $metaTemplateId): ?string
    {
        $result = $this->getTemplateById($metaTemplateId, ['category']);

        if (! $result['success']) {
            return null;
        }

        $category = strtoupper((string) ($result['data']['category'] ?? ''));

        return $category !== '' ? $category : null;
    }

    /**
     * Delete a template by name.
     *
     * Deletes every language variant of the name on the WhatsApp Business
     * Account — Meta has no language-scoped deletion.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function deleteTemplateByName(string $name, ?string $businessAccountId = null): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('delete template');
        }

        return $this->client->delete("{$accountId}/message_templates", ['name' => $name]);
    }

    /**
     * Delete a template by Meta template ID (the name is required by Meta as well).
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function deleteTemplateById(string $templateId, string $name, ?string $businessAccountId = null): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('delete template');
        }

        return $this->client->delete("{$accountId}/message_templates", [
            'hsm_id' => $templateId,
            'name' => $name,
        ]);
    }

    /**
     * Check the approval status and current category of a template from Meta.
     *
     * @return array{success: bool, status: string|null, category: string|null, error: string|null}
     */
    public function getTemplateStatus(string $metaTemplateId): array
    {
        $result = $this->client->get($metaTemplateId, ['fields' => 'status,category']);

        if ($result['success']) {
            $status = $result['data']['status'] ?? 'PENDING';
            $category = strtoupper((string) ($result['data']['category'] ?? ''));

            return ['success' => true, 'status' => strtolower((string) $status), 'category' => $category !== '' ? $category : null, 'error' => null];
        }

        return ['success' => false, 'status' => null, 'category' => null, 'error' => $result['error']];
    }
}
