<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

/**
 * Manages blocked WhatsApp users for the business phone number.
 *
 * Wraps the /{Phone-Number-ID}/block_users endpoints from the official
 * "WhatsApp Cloud API" Postman collection (Block Users).
 */
class BlockUserService
{
    public function __construct(public readonly CloudApiClient $client) {}

    /**
     * List users blocked by the business phone number.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getBlockedUsers(?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('get blocked users');
        }

        return $this->client->get("{$phoneNumberId}/block_users");
    }

    /**
     * Block one or more users by their phone numbers.
     *
     * @param  array<int, string>  $users  Phone numbers in international format.
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function blockUsers(array $users, ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('block users');
        }

        return $this->client->post("{$phoneNumberId}/block_users", [
            'messaging_product' => 'whatsapp',
            'block_users' => array_map(fn (string $user) => ['user' => $user], array_values($users)),
        ]);
    }

    /**
     * Unblock one or more users by their phone numbers.
     *
     * @param  array<int, string>  $users  Phone numbers in international format.
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function unblockUsers(array $users, ?string $phoneNumberId = null): array
    {
        if (! $phoneNumberId = $this->client->phoneNumberId($phoneNumberId)) {
            return $this->client->unconfiguredResponse('unblock users');
        }

        return $this->client->delete("{$phoneNumberId}/block_users", [], [
            'messaging_product' => 'whatsapp',
            'block_users' => array_map(fn (string $user) => ['user' => $user], array_values($users)),
        ]);
    }
}
