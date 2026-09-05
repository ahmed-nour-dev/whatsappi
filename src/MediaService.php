<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

use Illuminate\Support\Facades\Log;

/**
 * Manages media assets (images, audio, documents, stickers, videos).
 *
 * Wraps the /{Phone-Number-ID}/media and /{Media-ID} endpoints from the
 * official "WhatsApp Cloud API" Postman collection (Media).
 */
class MediaService
{
    public function __construct(public readonly CloudApiClient $client) {}

    /**
     * Upload media to Meta and get its media ID for use in messages.
     *
     * @param  string  $fileContents  Raw binary contents of the file.
     * @return array{success: bool, media_id: string|null, error: string|null}
     */
    public function uploadMedia(string $fileContents, string $mimeType, string $fileName = 'file', ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            $this->client->unconfiguredResponse('upload media');

            return ['success' => false, 'media_id' => null, 'error' => 'WhatsApp API is not configured.'];
        }

        $result = $this->client->postMultipart("{$phoneNumberId}/media", $fileContents, $fileName, $mimeType, [
            'messaging_product' => 'whatsapp',
            'type' => $mimeType,
        ]);

        if ($result['success']) {
            $mediaId = $result['data']['id'] ?? null;
            Log::info('[WhatsApp] Media uploaded.', ['media_id' => $mediaId, 'mime_type' => $mimeType]);

            return ['success' => true, 'media_id' => $mediaId, 'error' => null];
        }

        Log::error('[WhatsApp] Failed to upload media.', [
            'mime_type' => $mimeType,
            'status' => $result['status'],
            'error' => $result['error'],
        ]);

        return ['success' => false, 'media_id' => null, 'error' => $result['error']];
    }

    /**
     * Retrieve the temporary download URL for a media ID (valid for 5 minutes).
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getMediaUrl(string $mediaId, ?string $phoneNumberId = null): array
    {
        $query = [];

        if ($phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            $query['phone_number_id'] = $phoneNumberId;
        }

        return $this->client->get($mediaId, $query);
    }

    /**
     * Download media binary contents from a URL returned by getMediaUrl().
     *
     * @return array{success: bool, contents: string|null, error: string|null, status: int}
     */
    public function downloadMedia(string $mediaUrl): array
    {
        return $this->client->download($mediaUrl);
    }

    /**
     * Delete previously uploaded media.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function deleteMedia(string $mediaId, ?string $phoneNumberId = null): array
    {
        $query = [];

        if ($phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            $query['phone_number_id'] = $phoneNumberId;
        }

        return $this->client->delete($mediaId, $query);
    }
}
