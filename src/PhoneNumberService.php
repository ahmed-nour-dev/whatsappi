<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

use Illuminate\Support\Facades\Log;

/**
 * Manages business phone numbers: discovery, registration and verification.
 *
 * Wraps the phone number endpoints from the official "WhatsApp Cloud API"
 * Postman collection (Phone Numbers, Registration, OnPrem Account Migration).
 */
class PhoneNumberService
{
    public function __construct(public readonly CloudApiClient $client) {}

    /**
     * List all phone numbers on the WhatsApp Business Account.
     *
     * @param  array<string, mixed>  $query  Optional filters (fields, filtering, ...).
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getPhoneNumbers(?string $businessAccountId = null, array $query = []): array
    {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('get phone numbers');
        }

        return $this->client->get("{$accountId}/phone_numbers", $query);
    }

    /**
     * Get a single phone number by ID.
     *
     * @param  array<int, string>  $fields
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getPhoneNumber(?string $phoneNumberId = null, array $fields = []): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('get phone number');
        }

        $query = $fields !== [] ? ['fields' => implode(',', $fields)] : [];

        return $this->client->get($phoneNumberId, $query);
    }

    /**
     * Get the display name approval status of a phone number.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getDisplayNameStatus(?string $phoneNumberId = null): array
    {
        return $this->getPhoneNumber($phoneNumberId, ['name_status']);
    }

    /**
     * Register a phone number with the Cloud API, setting the two-step
     * verification PIN in the same call. Also used when migrating an
     * account from the On-Premises API.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function registerPhone(string $pin, ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('register phone');
        }

        Log::info('register phone', [$phoneNumberId]);

        return $this->client->post("{$phoneNumberId}/register", [
            'messaging_product' => 'whatsapp',
            'pin' => $pin,
        ]);
    }

    /**
     * Deregister a phone number from the Cloud API.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function deregisterPhone(?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('deregister phone');
        }

        return $this->client->post("{$phoneNumberId}/deregister");
    }

    /**
     * Request a verification code (SMS or voice call) to prove phone ownership.
     *
     * @param  string  $codeMethod  SMS or VOICE.
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function requestVerificationCode(string $codeMethod = 'SMS', string $language = 'en_US', ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('request verification code');
        }

        return $this->client->post("{$phoneNumberId}/request_code", [
            'code_method' => $codeMethod,
            'language' => $language,
        ]);
    }

    /**
     * Verify a phone number with the code received via SMS/voice.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function verifyCode(string $code, ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('verify code');
        }

        return $this->client->post("{$phoneNumberId}/verify_code", ['code' => $code]);
    }

    /**
     * Set or change the two-step verification PIN of a registered phone number.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function setTwoStepVerification(string $pin, ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('set two-step verification');
        }

        return $this->client->post($phoneNumberId, ['pin' => $pin]);
    }
}
