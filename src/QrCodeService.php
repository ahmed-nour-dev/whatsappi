<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

/**
 * Manages WhatsApp message QR codes (click-to-chat shortcuts).
 *
 * Wraps the /{Phone-Number-ID}/message_qrdls endpoints from the official
 * "WhatsApp Cloud API" Postman collection (QR codes).
 */
class QrCodeService
{
    public function __construct(public readonly CloudApiClient $client) {}

    /**
     * List all QR codes, or a single one when $code is given.
     *
     * @param  array<int, string>  $fields  e.g. ['code', 'prefilled_message', 'qr_image_url.format(SVG)'].
     * @param  string|null  $format  Image format filter (PNG or SVG).
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getQrCodes(?string $phoneNumberId = null, array $fields = [], ?string $code = null, ?string $format = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('get QR codes');
        }

        if ($fields !== [] && $format !== null) {
            $fields = array_map(
                fn (string $field) => $field === 'qr_image_url' ? "qr_image_url.format({$format})" : $field,
                $fields
            );
        }

        $query = array_filter([
            'fields' => $fields !== [] ? implode(',', $fields) : null,
            'code' => $code,
        ]);

        return $this->client->get("{$phoneNumberId}/message_qrdls", $query);
    }

    /**
     * Get a single QR code by its ID.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getQrCode(string $qrCodeId, ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('get QR code');
        }

        return $this->client->get("{$phoneNumberId}/message_qrdls/{$qrCodeId}");
    }

    /**
     * Create a QR code with a prefilled message.
     *
     * @param  string  $imageFormat  PNG or SVG.
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function createQrCode(string $prefilledMessage, string $imageFormat = 'PNG', ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('create QR code');
        }

        return $this->client->post("{$phoneNumberId}/message_qrdls", [
            'prefilled_message' => $prefilledMessage,
            'generate_qr_image' => $imageFormat,
        ]);
    }

    /**
     * Update the prefilled message of an existing QR code.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function updateQrCode(string $code, string $prefilledMessage, ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('update QR code');
        }

        return $this->client->post("{$phoneNumberId}/message_qrdls", [
            'code' => $code,
            'prefilled_message' => $prefilledMessage,
        ]);
    }

    /**
     * Delete a QR code.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function deleteQrCode(string $qrCodeId, ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('delete QR code');
        }

        return $this->client->delete("{$phoneNumberId}/message_qrdls/{$qrCodeId}");
    }
}
