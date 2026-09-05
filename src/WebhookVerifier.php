<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

/**
 * Verifies incoming Meta webhook requests: the one-time subscription
 * handshake (hub.mode/hub.verify_token/hub.challenge) and the
 * X-Hub-Signature-256 header on every subsequent event delivery.
 */
class WebhookVerifier
{
    /**
     * Whether a webhook subscription (GET) request should be accepted.
     *
     * Meta sends hub_mode=subscribe with hub_verify_token; the challenge
     * is only echoed back by the caller once this returns true.
     */
    public function isValidSubscriptionRequest(?string $mode, ?string $token, ?string $verifyToken = null): bool
    {
        $verifyToken ??= (string) config('whatsapp-cloud-api.verify_token');

        return $mode === 'subscribe' && $verifyToken !== '' && $token === $verifyToken;
    }

    /**
     * Whether the X-Hub-Signature-256 header matches the HMAC-SHA256 of the
     * raw request body, keyed by the app secret.
     *
     * Meta computes the signature over the raw body, so pass it exactly as
     * received (before any JSON decoding).
     */
    public function hasValidSignature(string $rawBody, ?string $signatureHeader, ?string $appSecret = null): bool
    {
        $appSecret ??= (string) config('whatsapp-cloud-api.app_secret');

        if ($appSecret === '' || empty($signatureHeader)) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $rawBody, $appSecret);

        return hash_equals($expected, $signatureHeader);
    }
}
