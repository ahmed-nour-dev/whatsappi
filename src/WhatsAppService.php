<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

/**
 * High-level entry point for the WhatsApp Cloud API (Meta).
 *
 * Composes the dedicated domain services under AhmedNour\WhatsAppCloudApi,
 * which mirror the official "WhatsApp Cloud API" Postman collection:
 *
 * - $messages        Send text/media/interactive/template messages, read receipts, typing
 * - $templates       Template CRUD, namespace, Meta approval submission
 * - $media           Media upload, download, deletion
 * - $phoneNumbers    Phone number discovery, registration, verification
 * - $account         WABA, business portfolios, app subscription, billing, tokens
 * - $businessProfile Business profile and resumable uploads
 * - $qrCodes         Message QR code management
 * - $analytics       Messaging and conversation analytics
 * - $blockUsers      Blocked user management
 * - $commerce        Cart and catalog visibility settings
 * - $flows           WhatsApp Flows and endpoint encryption
 */
class WhatsAppService
{
    public function __construct(
        public readonly CloudApiClient $client,
        public readonly MessageService $messages,
        public readonly TemplateService $templates,
        public readonly MediaService $media,
        public readonly PhoneNumberService $phoneNumbers,
        public readonly AccountService $account,
        public readonly BusinessProfileService $businessProfile,
        public readonly QrCodeService $qrCodes,
        public readonly AnalyticsService $analytics,
        public readonly BlockUserService $blockUsers,
        public readonly CommerceService $commerce,
        public readonly FlowService $flows,
    ) {}

    /**
     * Send a pre-approved template message via the WhatsApp Cloud API.
     *
     * @param  array<int, array<string, mixed>>  $components  Template component parameters
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendTemplateMessage(string $to, string $templateName, string $language = 'en', array $components = []): array
    {
        return $this->messages->sendTemplateMessage($to, $templateName, $language, $components);
    }

    /**
     * Check the approval status of a template from Meta.
     *
     * @return array{success: bool, status: string|null, category: string|null, error: string|null}
     */
    public function getTemplateStatus(string $metaTemplateId): array
    {
        return $this->templates->getTemplateStatus($metaTemplateId);
    }

    /**
     * Send a test message using the hello_world template.
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendTestMessage(string $to): array
    {
        return $this->messages->sendTemplateMessage($to, 'hello_world', 'en_US');
    }
}
