<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi\Tests\Unit;

use AhmedNour\WhatsAppCloudApi\Tests\TestCase;
use AhmedNour\WhatsAppCloudApi\WebhookVerifier;

class WebhookVerifierTest extends TestCase
{
    private WebhookVerifier $verifier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->verifier = new WebhookVerifier;
    }

    public function test_subscription_request_is_valid_when_mode_and_token_match(): void
    {
        $this->assertTrue($this->verifier->isValidSubscriptionRequest('subscribe', 'secret', 'secret'));
    }

    public function test_subscription_request_is_rejected_on_token_mismatch(): void
    {
        $this->assertFalse($this->verifier->isValidSubscriptionRequest('subscribe', 'wrong', 'secret'));
    }

    public function test_subscription_request_is_rejected_when_mode_is_not_subscribe(): void
    {
        $this->assertFalse($this->verifier->isValidSubscriptionRequest('unsubscribe', 'secret', 'secret'));
    }

    public function test_subscription_request_is_rejected_when_no_verify_token_is_configured(): void
    {
        $this->assertFalse($this->verifier->isValidSubscriptionRequest('subscribe', 'secret', ''));
    }

    public function test_signature_is_valid_for_matching_hmac(): void
    {
        $body = '{"object":"whatsapp_business_account"}';
        $signature = 'sha256='.hash_hmac('sha256', $body, 'app-secret');

        $this->assertTrue($this->verifier->hasValidSignature($body, $signature, 'app-secret'));
    }

    public function test_signature_is_rejected_for_tampered_body(): void
    {
        $signature = 'sha256='.hash_hmac('sha256', 'original', 'app-secret');

        $this->assertFalse($this->verifier->hasValidSignature('tampered', $signature, 'app-secret'));
    }

    public function test_signature_is_rejected_when_no_app_secret_is_configured(): void
    {
        $body = '{"object":"whatsapp_business_account"}';
        $signature = 'sha256='.hash_hmac('sha256', $body, 'app-secret');

        $this->assertFalse($this->verifier->hasValidSignature($body, $signature, ''));
    }

    public function test_signature_is_rejected_when_header_is_missing(): void
    {
        $this->assertFalse($this->verifier->hasValidSignature('{}', null, 'app-secret'));
    }
}
