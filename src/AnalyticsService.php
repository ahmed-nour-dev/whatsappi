<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

/**
 * Retrieves messaging and conversation analytics for the WABA.
 *
 * Wraps the analytics fields from the official "WhatsApp Cloud API"
 * Postman collection (Analytics).
 */
class AnalyticsService
{
    public function __construct(public readonly CloudApiClient $client) {}

    /**
     * Get messaging analytics (sent, delivered, read, cost) for a period.
     *
     * @param  int  $start  Unix timestamp of the period start.
     * @param  int  $end  Unix timestamp of the period end.
     * @param  string  $granularity  HALF_HOUR, DAY or MONTH.
     * @param  array<int, string>  $phoneNumbers  Phone numbers to filter on (empty = all).
     * @param  array<int, string>  $countryCodes  Country codes to filter on (empty = all).
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getAnalytics(
        int $start,
        int $end,
        string $granularity = 'DAY',
        array $phoneNumbers = [],
        array $countryCodes = [],
        ?string $businessAccountId = null,
    ): array {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('get analytics');
        }

        $fields = sprintf(
            'analytics.start(%d).end(%d).granularity(%s).phone_numbers(%s).country_codes(%s)',
            $start,
            $end,
            $granularity,
            json_encode(array_values($phoneNumbers)),
            json_encode(array_values($countryCodes))
        );

        return $this->client->get($accountId, ['fields' => $fields]);
    }

    /**
     * Get conversation analytics (volume and cost by type/direction/category).
     *
     * @param  int  $start  Unix timestamp of the period start.
     * @param  int  $end  Unix timestamp of the period end.
     * @param  string  $granularity  DAILY, MONTHLY or HALF_HOUR.
     * @param  array<int, string>  $conversationDirections  e.g. ['business_initiated', 'user_initiated'].
     * @param  array<int, string>  $dimensions  e.g. ['conversation_type', 'conversation_direction'].
     * @param  array<int, string>  $conversationTypes  e.g. ['regular', 'free_entry_point', 'free_tier'].
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function getConversationAnalytics(
        int $start,
        int $end,
        string $granularity = 'MONTHLY',
        array $conversationDirections = [],
        array $dimensions = ['conversation_type', 'conversation_direction'],
        array $conversationTypes = [],
        ?string $businessAccountId = null,
    ): array {
        if (! $accountId = $this->client->businessAccountId($businessAccountId)) {
            return $this->client->unconfiguredResponse('get conversation analytics');
        }

        $fields = sprintf(
            'conversation_analytics.start(%d).end(%d).granularity(%s).conversation_directions(%s).conversation_types(%s).dimensions(%s)',
            $start,
            $end,
            $granularity,
            json_encode(array_values($conversationDirections)),
            json_encode(array_values($conversationTypes)),
            json_encode(array_values($dimensions))
        );

        return $this->client->get($accountId, ['fields' => $fields]);
    }
}
