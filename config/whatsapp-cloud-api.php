<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------
    | Phone Number ID
    |--------------------------------------------------------------------
    |
    | The default WhatsApp Business phone number ID used when a call site
    | does not pass one explicitly. Found on the Meta App Dashboard under
    | WhatsApp > API Setup.
    |
    */
    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),

    /*
    |--------------------------------------------------------------------
    | WhatsApp Business Account ID (WABA)
    |--------------------------------------------------------------------
    */
    'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),

    /*
    |--------------------------------------------------------------------
    | API Token
    |--------------------------------------------------------------------
    |
    | A system user access token (recommended) or temporary token used to
    | authenticate every Graph API call.
    |
    */
    'api_token' => env('WHATSAPP_API_TOKEN'),

    /*
    |--------------------------------------------------------------------
    | Webhook Verify Token
    |--------------------------------------------------------------------
    |
    | An arbitrary string you choose and register with Meta when setting
    | up the webhook subscription. Used by WebhookVerifier to validate the
    | GET handshake request.
    |
    */
    'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),

    /*
    |--------------------------------------------------------------------
    | App Secret
    |--------------------------------------------------------------------
    |
    | The Meta app secret, used by WebhookVerifier to validate the
    | X-Hub-Signature-256 header on incoming webhook events.
    |
    */
    'app_secret' => env('WHATSAPP_APP_SECRET'),

    /*
    |--------------------------------------------------------------------
    | API URL
    |--------------------------------------------------------------------
    */
    'api_url' => env('WHATSAPP_API_URL', 'https://graph.facebook.com/v21.0'),

];
