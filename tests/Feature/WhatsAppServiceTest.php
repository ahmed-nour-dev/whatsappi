<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi\Tests\Feature;

use AhmedNour\WhatsAppCloudApi\Tests\TestCase;
use AhmedNour\WhatsAppCloudApi\WhatsAppService;
use Illuminate\Support\Facades\Http;

class WhatsAppServiceTest extends TestCase
{
    private WhatsAppService $whatsApp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->whatsApp = $this->app->make(WhatsAppService::class);
    }

    public function test_send_text_message_posts_expected_payload(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.abc123']]], 200),
        ]);

        $result = $this->whatsApp->messages->sendTextMessage('+20 100 555 1234', 'Hello there', true);

        $this->assertTrue($result['success']);
        $this->assertSame('wamid.abc123', $result['message_id']);
        $this->assertNull($result['error']);

        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v21.0/123456789/messages'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['messaging_product'] === 'whatsapp'
            && $request['to'] === '201005551234'
            && $request['type'] === 'text'
            && $request['text']['body'] === 'Hello there'
            && $request['text']['preview_url'] === true);
    }

    public function test_send_message_returns_error_on_api_failure(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid phone number']], 400),
        ]);

        $result = $this->whatsApp->messages->sendTextMessage('123', 'Hi');

        $this->assertFalse($result['success']);
        $this->assertNull($result['message_id']);
        $this->assertSame('Invalid phone number', $result['error']);
    }

    public function test_send_message_fails_when_not_configured(): void
    {
        config()->set('whatsapp-cloud-api.api_token');
        Http::fake();

        $result = $this->whatsApp->messages->sendTextMessage('123', 'Hi');

        $this->assertFalse($result['success']);
        $this->assertSame('WhatsApp API is not configured.', $result['error']);
        Http::assertNothingSent();
    }

    public function test_send_template_message_keeps_backward_compatible_shape(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.tpl1']]], 200),
        ]);

        $result = $this->whatsApp->sendTemplateMessage('15551234567', 'order_update', 'en', [
            ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => 'John']]],
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame('wamid.tpl1', $result['message_id']);

        Http::assertSent(fn ($request) => $request['type'] === 'template'
            && $request['template']['name'] === 'order_update'
            && $request['template']['language']['code'] === 'en'
            && $request['template']['components'][0]['parameters'][0]['text'] === 'John');
    }

    public function test_send_media_message_by_url_uses_link_instead_of_id(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.img']]], 200),
        ]);

        $result = $this->whatsApp->messages->sendDocumentMessageByUrl('15551234567', 'https://example.com/q.pdf', 'Quote', 'quote.pdf');

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => $request['type'] === 'document'
            && $request['document']['link'] === 'https://example.com/q.pdf'
            && $request['document']['caption'] === 'Quote'
            && $request['document']['filename'] === 'quote.pdf'
            && ! isset($request['document']['id']));
    }

    public function test_reply_context_is_included_when_replying_to_message(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.reply']]], 200),
        ]);

        $this->whatsApp->messages->sendTextMessage('15551234567', 'Got it', false, 'wamid.original');

        Http::assertSent(fn ($request) => $request['context']['message_id'] === 'wamid.original');
    }

    public function test_mark_message_as_read_uses_put(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['success' => true], 200),
        ]);

        $result = $this->whatsApp->messages->markMessageAsRead('wamid.read1');

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => $request->method() === 'PUT'
            && $request['status'] === 'read'
            && $request['message_id'] === 'wamid.read1');
    }

    public function test_get_template_status_returns_lowercased_status(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['status' => 'APPROVED'], 200),
        ]);

        $result = $this->whatsApp->getTemplateStatus('meta-tpl-1');

        $this->assertTrue($result['success']);
        $this->assertSame('approved', $result['status']);
    }

    public function test_get_templates_targets_waba_message_templates(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['data' => [['name' => 'order_ready']]], 200),
        ]);

        $result = $this->whatsApp->templates->getTemplates(['limit' => 10]);

        $this->assertTrue($result['success']);
        $this->assertSame('order_ready', $result['data']['data'][0]['name']);

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://graph.facebook.com/v21.0/987654321/message_templates')
            && $request['limit'] === 10);
    }

    public function test_register_phone_sends_pin(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['success' => true], 200),
        ]);

        $result = $this->whatsApp->phoneNumbers->registerPhone('123456');

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v21.0/123456789/register'
            && $request['messaging_product'] === 'whatsapp'
            && $request['pin'] === '123456');
    }

    public function test_get_phone_numbers_targets_waba(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['data' => [['id' => '123456789', 'verified_name' => 'ECC']]], 200),
        ]);

        $result = $this->whatsApp->phoneNumbers->getPhoneNumbers();

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => $request->method() === 'GET'
            && str_starts_with($request->url(), 'https://graph.facebook.com/v21.0/987654321/phone_numbers'));
    }

    public function test_upload_media_returns_media_id(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['id' => 'media-42'], 200),
        ]);

        $result = $this->whatsApp->media->uploadMedia('binary-contents', 'image/png', 'logo.png');

        $this->assertTrue($result['success']);
        $this->assertSame('media-42', $result['media_id']);

        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v21.0/123456789/media');
    }

    public function test_delete_media_passes_phone_number_id_query(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['success' => true], 200),
        ]);

        $result = $this->whatsApp->media->deleteMedia('media-42');

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && str_starts_with($request->url(), 'https://graph.facebook.com/v21.0/media-42')
            && str_contains($request->url(), 'phone_number_id=123456789'));
    }

    public function test_create_qr_code_posts_prefilled_message(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['code' => 'QR1', 'deep_link_url' => 'https://wa.me/qr/QR1'], 200),
        ]);

        $result = $this->whatsApp->qrCodes->createQrCode('Hello from ECC', 'SVG');

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v21.0/123456789/message_qrdls'
            && $request['prefilled_message'] === 'Hello from ECC'
            && $request['generate_qr_image'] === 'SVG');
    }

    public function test_get_analytics_builds_fields_query(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['analytics' => []], 200),
        ]);

        $result = $this->whatsApp->analytics->getAnalytics(1680503760, 1680564980, 'DAY', [], ['US', 'BR']);

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => str_contains(urldecode($request->url()), 'analytics.start(1680503760).end(1680564980).granularity(DAY)')
            && str_contains(urldecode($request->url()), 'country_codes(["US","BR"])'));
    }

    public function test_block_users_posts_block_users_payload(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['success' => true], 200),
        ]);

        $result = $this->whatsApp->blockUsers->blockUsers(['15550001', '15550002']);

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v21.0/123456789/block_users'
            && $request['messaging_product'] === 'whatsapp'
            && $request['block_users'] === [['user' => '15550001'], ['user' => '15550002']]);
    }

    public function test_subscribe_app_posts_to_waba_subscribed_apps(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['success' => true], 200),
        ]);

        $result = $this->whatsApp->account->subscribeApp();

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'https://graph.facebook.com/v21.0/987654321/subscribed_apps');
    }

    public function test_send_test_message_uses_hello_world_template(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);

        $result = $this->whatsApp->sendTestMessage('15551234567');

        $this->assertTrue($result['success']);

        Http::assertSent(fn ($request) => $request['template']['name'] === 'hello_world'
            && $request['template']['language']['code'] === 'en_US');
    }
}
