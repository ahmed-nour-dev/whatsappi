<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

/**
 * Manages the WhatsApp business profile and resumable profile-picture uploads.
 *
 * Wraps the profile endpoints from the official "WhatsApp Cloud API"
 * Postman collection (Business Profiles).
 */
class BusinessProfileService
{
    /**
     * All fields supported by the business profile endpoint.
     *
     * @var array<int, string>
     */
    public const PROFILE_FIELDS = [
        'about',
        'address',
        'description',
        'email',
        'profile_picture_url',
        'websites',
        'vertical',
    ];

    public function __construct(public readonly CloudApiClient $client) {}

    /**
     * Get the business profile of the phone number.
     *
     * @param  array<int, string>  $fields
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getBusinessProfile(?string $phoneNumberId = null, array $fields = self::PROFILE_FIELDS): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('get business profile');
        }

        return $this->client->get("{$phoneNumberId}/whatsapp_business_profile", [
            'fields' => implode(',', $fields),
        ]);
    }

    /**
     * Update the business profile of the phone number.
     *
     * @param  array<string, mixed>  $profile  Profile fields, e.g. ['about' => '...', 'websites' => [...]].
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function updateBusinessProfile(array $profile, ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('update business profile');
        }

        return $this->client->post(
            "{$phoneNumberId}/whatsapp_business_profile",
            array_merge(['messaging_product' => 'whatsapp'], $profile)
        );
    }

    /**
     * Create a resumable upload session (used for profile pictures).
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function createUploadSession(string $appId, int $fileLength, string $fileType, string $fileName): array
    {
        return $this->client->post("{$appId}/uploads", [
            'file_length' => $fileLength,
            'file_type' => $fileType,
            'file_name' => $fileName,
        ]);
    }

    /**
     * Upload the raw file data to a resumable upload session.
     *
     * @param  string  $uploadId  The upload session ID (e.g. "upload:...").
     * @param  int  $fileOffset  Byte offset to resume from (0 for a fresh upload).
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function uploadFileData(string $uploadId, string $fileContents, int $fileOffset = 0): array
    {
        return $this->client->postBinary($uploadId, $fileContents, ['file_offset' => (string) $fileOffset]);
    }

    /**
     * Query the status of a resumable upload session.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getUploadStatus(string $uploadId): array
    {
        return $this->client->get($uploadId);
    }
}
