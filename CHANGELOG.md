# Changelog

All notable changes to `laravel-whatsapp-cloud-api` will be documented in this file.

## [Unreleased]

### Added

- Initial extraction: `CloudApiClient`, `WhatsAppService` aggregate, and eleven domain services
  (`AccountService`, `AnalyticsService`, `BlockUserService`, `BusinessProfileService`,
  `CommerceService`, `FlowService`, `MediaService`, `MessageService`, `PhoneNumberService`,
  `QrCodeService`, `TemplateService`) covering the official WhatsApp Cloud API Postman collection.
- `WebhookVerifier` for validating the Meta webhook subscription handshake and
  `X-Hub-Signature-256` signature, framework-request-agnostic.
- Publishable `whatsapp-cloud-api` config.
