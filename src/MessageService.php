<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

use Illuminate\Support\Facades\Log;

/**
 * Sends all WhatsApp Cloud API message types and manages read receipts.
 *
 * Wraps the /{Phone-Number-ID}/messages endpoints from the official
 * "WhatsApp Cloud API" Postman collection (Messages, Typing indicators).
 */
class MessageService
{
    public function __construct(public readonly CloudApiClient $client) {}

    /**
     * Send a text message, optionally replying to a previous message.
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendTextMessage(string $to, string $body, bool $previewUrl = false, ?string $replyToMessageId = null): array
    {
        return $this->send($to, array_filter([
            'type' => 'text',
            'text' => ['body' => $body, 'preview_url' => $previewUrl],
            'context' => $this->replyContext($replyToMessageId),
        ]));
    }

    /**
     * React to a received message with an emoji. Pass an empty emoji to remove a reaction.
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendReactionMessage(string $to, string $messageId, string $emoji): array
    {
        return $this->send($to, [
            'type' => 'reaction',
            'reaction' => ['message_id' => $messageId, 'emoji' => $emoji],
        ]);
    }

    /**
     * Send an image uploaded to Meta (by media ID).
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendImageMessage(string $to, string $mediaId, ?string $caption = null, ?string $replyToMessageId = null): array
    {
        return $this->sendMediaMessage($to, 'image', $mediaId, false, ['caption' => $caption], $replyToMessageId);
    }

    /**
     * Send an image hosted on a public URL.
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendImageMessageByUrl(string $to, string $url, ?string $caption = null, ?string $replyToMessageId = null): array
    {
        return $this->sendMediaMessage($to, 'image', $url, true, ['caption' => $caption], $replyToMessageId);
    }

    /**
     * Send an audio clip uploaded to Meta (by media ID).
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendAudioMessage(string $to, string $mediaId, ?string $replyToMessageId = null): array
    {
        return $this->sendMediaMessage($to, 'audio', $mediaId, false, [], $replyToMessageId);
    }

    /**
     * Send an audio clip hosted on a public URL.
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendAudioMessageByUrl(string $to, string $url, ?string $replyToMessageId = null): array
    {
        return $this->sendMediaMessage($to, 'audio', $url, true, [], $replyToMessageId);
    }

    /**
     * Send a document uploaded to Meta (by media ID).
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendDocumentMessage(string $to, string $mediaId, ?string $caption = null, ?string $fileName = null, ?string $replyToMessageId = null): array
    {
        return $this->sendMediaMessage($to, 'document', $mediaId, false, ['caption' => $caption, 'filename' => $fileName], $replyToMessageId);
    }

    /**
     * Send a document hosted on a public URL.
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendDocumentMessageByUrl(string $to, string $url, ?string $caption = null, ?string $fileName = null, ?string $replyToMessageId = null): array
    {
        return $this->sendMediaMessage($to, 'document', $url, true, ['caption' => $caption, 'filename' => $fileName], $replyToMessageId);
    }

    /**
     * Send a sticker uploaded to Meta (by media ID).
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendStickerMessage(string $to, string $mediaId, ?string $replyToMessageId = null): array
    {
        return $this->sendMediaMessage($to, 'sticker', $mediaId, false, [], $replyToMessageId);
    }

    /**
     * Send a sticker hosted on a public URL.
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendStickerMessageByUrl(string $to, string $url, ?string $replyToMessageId = null): array
    {
        return $this->sendMediaMessage($to, 'sticker', $url, true, [], $replyToMessageId);
    }

    /**
     * Send a video uploaded to Meta (by media ID).
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendVideoMessage(string $to, string $mediaId, ?string $caption = null, ?string $replyToMessageId = null): array
    {
        return $this->sendMediaMessage($to, 'video', $mediaId, false, ['caption' => $caption], $replyToMessageId);
    }

    /**
     * Send a video hosted on a public URL.
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendVideoMessageByUrl(string $to, string $url, ?string $caption = null, ?string $replyToMessageId = null): array
    {
        return $this->sendMediaMessage($to, 'video', $url, true, ['caption' => $caption], $replyToMessageId);
    }

    /**
     * Send one or more contact cards.
     *
     * @param  array<int, array<string, mixed>>  $contacts  Contacts objects per the Meta schema.
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendContactsMessage(string $to, array $contacts, ?string $replyToMessageId = null): array
    {
        return $this->send($to, array_filter([
            'type' => 'contacts',
            'contacts' => $contacts,
            'context' => $this->replyContext($replyToMessageId),
        ]));
    }

    /**
     * Send a location pin.
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendLocationMessage(string $to, float $latitude, float $longitude, ?string $name = null, ?string $address = null, ?string $replyToMessageId = null): array
    {
        return $this->send($to, array_filter([
            'type' => 'location',
            'location' => array_filter([
                'latitude' => $latitude,
                'longitude' => $longitude,
                'name' => $name,
                'address' => $address,
            ], fn ($value) => $value !== null),
            'context' => $this->replyContext($replyToMessageId),
        ]));
    }

    /**
     * Send a raw interactive message payload (lists, reply buttons, products,
     * catalog, order details/status, flows, etc.).
     *
     * @param  array<string, mixed>  $interactive  Interactive object per the Meta schema.
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendInteractiveMessage(string $to, array $interactive, ?string $replyToMessageId = null): array
    {
        return $this->send($to, array_filter([
            'type' => 'interactive',
            'interactive' => $interactive,
            'context' => $this->replyContext($replyToMessageId),
        ]));
    }

    /**
     * Send an interactive list message (up to 10 sections/rows).
     *
     * @param  array<int, array<string, mixed>>  $sections
     * @param  array<string, mixed>|null  $header
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendListMessage(string $to, string $bodyText, string $buttonText, array $sections, ?array $header = null, ?string $footer = null, ?string $replyToMessageId = null): array
    {
        return $this->sendInteractiveMessage($to, array_filter([
            'type' => 'list',
            'header' => $header,
            'body' => ['text' => $bodyText],
            'footer' => $footer !== null ? ['text' => $footer] : null,
            'action' => ['button' => $buttonText, 'sections' => $sections],
        ]), $replyToMessageId);
    }

    /**
     * Send an interactive reply-button message (up to 3 buttons).
     *
     * @param  array<int, array{id: string, title: string}>  $buttons
     * @param  array<string, mixed>|null  $header
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendReplyButtonsMessage(string $to, string $bodyText, array $buttons, ?array $header = null, ?string $footer = null, ?string $replyToMessageId = null): array
    {
        return $this->sendInteractiveMessage($to, array_filter([
            'type' => 'button',
            'header' => $header,
            'body' => ['text' => $bodyText],
            'footer' => $footer !== null ? ['text' => $footer] : null,
            'action' => [
                'buttons' => array_map(
                    fn (array $button) => ['type' => 'reply', 'reply' => $button],
                    $buttons
                ),
            ],
        ]), $replyToMessageId);
    }

    /**
     * Send a pre-approved template message.
     *
     * @param  array<int, array<string, mixed>>  $components  Template component parameters.
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendTemplateMessage(string $to, string $templateName, string $language = 'en', array $components = []): array
    {
        $template = [
            'name' => $templateName,
            'language' => ['code' => $language],
        ];

        if ($components !== []) {
            $template['components'] = $components;
        }

        return $this->send($to, ['type' => 'template', 'template' => $template]);
    }

    /**
     * Send a single product message from a linked catalog.
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendSingleProductMessage(string $to, string $catalogId, string $productRetailerId, string $bodyText, ?string $footer = null): array
    {
        return $this->sendInteractiveMessage($to, array_filter([
            'type' => 'product',
            'body' => ['text' => $bodyText],
            'footer' => $footer !== null ? ['text' => $footer] : null,
            'action' => ['catalog_id' => $catalogId, 'product_retailer_id' => $productRetailerId],
        ]));
    }

    /**
     * Send a multi-product message from a linked catalog.
     *
     * @param  array<int, array<string, mixed>>  $sections
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendMultiProductMessage(string $to, string $catalogId, string $bodyText, array $sections, ?array $header = null): array
    {
        return $this->sendInteractiveMessage($to, array_filter([
            'type' => 'product_list',
            'header' => $header,
            'body' => ['text' => $bodyText],
            'action' => ['catalog_id' => $catalogId, 'sections' => $sections],
        ]));
    }

    /**
     * Send a catalog message inviting the customer to browse the full catalog.
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendCatalogMessage(string $to, string $bodyText, string $parameterValue, ?string $footer = null, ?string $thumbnailProductRetailerId = null): array
    {
        return $this->sendInteractiveMessage($to, array_filter([
            'type' => 'catalog_message',
            'body' => ['text' => $bodyText],
            'footer' => $footer !== null ? ['text' => $footer] : null,
            'action' => array_filter([
                'name' => 'catalog_message',
                'parameters' => ['thumbnail_product_retailer_id' => $thumbnailProductRetailerId],
            ]),
        ]));
    }

    /**
     * Mark a received message as read.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function markMessageAsRead(string $messageId): array
    {
        if (! $this->client->isConfigured() || empty($this->client->phoneNumberId())) {
            return $this->client->unconfiguredResponse('mark message as read');
        }

        return $this->client->put($this->client->phoneNumberId().'/messages', [
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => $messageId,
        ]);
    }

    /**
     * Send a typing indicator (also marks the triggering message as read).
     *
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendTypingIndicator(string $to, string $messageId): array
    {
        return $this->send($to, [
            'status' => 'read',
            'message_id' => $messageId,
            'typing_indicator' => ['type' => 'text'],
        ]);
    }

    /**
     * Send any media message type either by Meta media ID or by public URL.
     *
     * @param  array<string, string|null>  $options  Extra media fields (caption, filename).
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    public function sendMediaMessage(string $to, string $type, string $media, bool $isLink = false, array $options = [], ?string $replyToMessageId = null): array
    {
        $mediaObject = array_filter(array_merge(
            [$isLink ? 'link' : 'id' => $media],
            $options,
        ), fn ($value) => $value !== null);

        return $this->send($to, array_filter([
            'type' => $type,
            $type => $mediaObject,
            'context' => $this->replyContext($replyToMessageId),
        ]));
    }

    /**
     * Post a payload to the messages endpoint and normalize the result.
     *
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, message_id: string|null, error: string|null}
     */
    private function send(string $to, array $payload): array
    {
        if (! $this->client->isConfigured() || empty($this->client->phoneNumberId())) {
            Log::error('[WhatsApp] Cannot send message: API token or phone number ID is not configured.');

            return ['success' => false, 'message_id' => null, 'error' => 'WhatsApp API is not configured.'];
        }

        $payload = array_merge([
            'messaging_product' => 'whatsapp',
            'to' => $this->normalizePhoneNumber($to),
        ], $payload);

        $result = $this->client->post($this->client->phoneNumberId().'/messages', $payload);

        if ($result['success']) {
            $messageId = $result['data']['messages'][0]['id'] ?? null;
            Log::info('[WhatsApp] Message sent.', [
                'to' => $to,
                'type' => $payload['type'] ?? 'status',
                'message_id' => $messageId,
            ]);

            return ['success' => true, 'message_id' => $messageId, 'error' => null];
        }

        Log::error('[WhatsApp] Failed to send message.', [
            'to' => $to,
            'type' => $payload['type'] ?? 'status',
            'status' => $result['status'],
            'error' => $result['error'],
        ]);

        return ['success' => false, 'message_id' => null, 'error' => $result['error']];
    }

    /**
     * Build the reply context object when replying to a message.
     *
     * @return array{message_id: string}|null
     */
    private function replyContext(?string $replyToMessageId): ?array
    {
        return $replyToMessageId !== null ? ['message_id' => $replyToMessageId] : null;
    }

    /**
     * Normalize a phone number by stripping every non-digit character.
     */
    private function normalizePhoneNumber(string $phone): string
    {
        return (string) preg_replace('/[^0-9]/', '', $phone);
    }
}
