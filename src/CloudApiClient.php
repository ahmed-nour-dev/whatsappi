<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Low-level HTTP client for the WhatsApp Cloud API (Meta Graph API).
 *
 * Centralizes authentication, configuration resolution, endpoint building
 * and normalized success/error responses for all WhatsApp domain services.
 */
class CloudApiClient
{
    public const DEFAULT_API_URL = 'https://graph.facebook.com/v21.0';

    /**
     * Whether the API token required for authenticated calls is configured.
     */
    public function isConfigured(): bool
    {
        return ! empty(config('whatsapp-cloud-api.api_token'));
    }

    /**
     * Build an absolute Graph API URL for the given path.
     */
    public function url(string $path): string
    {
        $base = rtrim((string) config('whatsapp-cloud-api.api_url', self::DEFAULT_API_URL), '/');

        return $base.'/'.ltrim($path, '/');
    }

    /**
     * Resolve the business phone number ID. An explicit override wins over config.
     */
    public function phoneNumberId(?string $phoneNumberId = null): ?string
    {
        $phoneNumberId = $phoneNumberId ?: config('whatsapp-cloud-api.phone_number_id');

        return $phoneNumberId ? (string) $phoneNumberId : null;
    }

    /**
     * Resolve the WhatsApp Business Account ID. An explicit override wins over config.
     */
    public function businessAccountId(?string $businessAccountId = null): ?string
    {
        $businessAccountId = $businessAccountId ?: config('whatsapp-cloud-api.business_account_id');

        return $businessAccountId ? (string) $businessAccountId : null;
    }

    /**
     * Perform an authenticated GET request.
     *
     * @param  array<string, mixed>  $query
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function get(string $path, array $query = []): array
    {
        return $this->sendRequest(
            fn () => Http::withToken(config('whatsapp-cloud-api.api_token'))
                ->timeout(15)
                ->connectTimeout(5)
                ->retry(2, 500)
                ->get($this->url($path), $query)
        );
    }

    /**
     * Perform an authenticated POST request with a JSON payload.
     *
     * POSTs are intentionally not retried: a timed-out request may have
     * succeeded server-side, and retrying could send duplicate messages
     * or create duplicate resources.
     *
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function post(string $path, array $payload = []): array
    {
        return $this->sendRequest(
            fn () => Http::withToken(config('whatsapp-cloud-api.api_token'))
                ->timeout(15)
                ->connectTimeout(5)
                ->post($this->url($path), $payload)
        );
    }

    /**
     * Perform an authenticated PUT request with a JSON payload.
     *
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function put(string $path, array $payload = []): array
    {
        return $this->sendRequest(
            fn () => Http::withToken(config('whatsapp-cloud-api.api_token'))
                ->timeout(15)
                ->connectTimeout(5)
                ->put($this->url($path), $payload)
        );
    }

    /**
     * Perform an authenticated DELETE request.
     *
     * Meta expects filters (name, hsm_id, phone_number_id, ...) as query
     * parameters, while some endpoints (e.g. unblock users) require a JSON
     * body instead, so both are supported explicitly.
     *
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $body
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function delete(string $path, array $query = [], array $body = []): array
    {
        $url = $this->url($path);

        if ($body === [] && $query !== []) {
            $url .= '?'.Arr::query($query);
        }

        return $this->sendRequest(
            fn () => Http::withToken(config('whatsapp-cloud-api.api_token'))
                ->timeout(15)
                ->connectTimeout(5)
                ->delete($url, $body)
        );
    }

    /**
     * Upload a file to the API using multipart/form-data (e.g. media uploads).
     *
     * @param  array<string, mixed>  $fields  Additional multipart form fields.
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function postMultipart(string $path, string $fileContents, string $fileName, string $mimeType, array $fields = []): array
    {
        return $this->sendRequest(
            fn () => Http::withToken(config('whatsapp-cloud-api.api_token'))
                ->timeout(30)
                ->connectTimeout(5)
                ->attach('file', $fileContents, $fileName, ['Content-Type' => $mimeType])
                ->post($this->url($path), $fields)
        );
    }

    /**
     * Send raw binary data to the API (e.g. resumable upload file data).
     *
     * @param  array<string, string>  $headers
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    public function postBinary(string $path, string $contents, array $headers = []): array
    {
        return $this->sendRequest(
            fn () => Http::withToken(config('whatsapp-cloud-api.api_token'))
                ->timeout(30)
                ->connectTimeout(5)
                ->withHeaders($headers)
                ->withBody($contents, 'application/octet-stream')
                ->post($this->url($path))
        );
    }

    /**
     * Download raw file contents from an absolute media URL.
     *
     * @return array{success: bool, contents: string|null, error: string|null, status: int}
     */
    public function download(string $url): array
    {
        try {
            $response = Http::withToken(config('whatsapp-cloud-api.api_token'))
                ->timeout(30)
                ->connectTimeout(5)
                ->retry(2, 500)
                ->get($url);
        } catch (RequestException $e) {
            $response = $e->response;
        } catch (ConnectionException $e) {
            return [
                'success' => false,
                'contents' => null,
                'error' => 'Connection to the WhatsApp API failed: '.$e->getMessage(),
                'status' => 0,
            ];
        }

        if ($response->successful()) {
            return ['success' => true, 'contents' => $response->body(), 'error' => null, 'status' => $response->status()];
        }

        return [
            'success' => false,
            'contents' => null,
            'error' => $this->extractError($response),
            'status' => $response->status(),
        ];
    }

    /**
     * Standard response for calls made while the integration is not configured.
     *
     * @return array{success: false, data: array<string, mixed>, error: string, status: int}
     */
    public function unconfiguredResponse(string $action): array
    {
        Log::error("[WhatsApp] Cannot {$action}: API token is not configured.");

        return ['success' => false, 'data' => [], 'error' => 'WhatsApp API is not configured.', 'status' => 0];
    }

    /**
     * Execute an HTTP request and normalize the outcome.
     *
     * HTTP client exceptions (failed statuses surfaced by the retry policy,
     * or connection failures) are converted into the standard error result
     * so callers always receive the documented array shape.
     *
     * @param  callable(): Response  $request
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    private function sendRequest(callable $request): array
    {
        try {
            return $this->normalizeResponse($request());
        } catch (RequestException $e) {
            return $this->normalizeResponse($e->response);
        } catch (ConnectionException $e) {
            return [
                'success' => false,
                'data' => [],
                'error' => 'Connection to the WhatsApp API failed: '.$e->getMessage(),
                'status' => 0,
            ];
        }
    }

    /**
     * Normalize an HTTP response into a consistent result array.
     *
     * @return array{success: bool, data: array<string, mixed>, error: string|null, status: int}
     */
    private function normalizeResponse(Response $response): array
    {
        if ($response->successful()) {
            return [
                'success' => true,
                'data' => $response->json() ?? [],
                'error' => null,
                'status' => $response->status(),
            ];
        }

        return [
            'success' => false,
            'data' => $response->json() ?? [],
            'error' => $this->extractError($response),
            'status' => $response->status(),
        ];
    }

    /**
     * Extract a descriptive error message from a failed Meta response.
     *
     * Combines Meta's primary message with any user-facing explanation
     * (error_user_title / error_user_msg), error_data details, subcode and
     * trace ID so failures can be diagnosed without re-running the request.
     * The full error payload is logged for debugging.
     */
    private function extractError(Response $response): string
    {
        $error = $response->json('error');

        if (! is_array($error)) {
            return (string) ($response->json('error_user_msg') ?? 'Unknown error');
        }

        Log::warning('[WhatsApp] API request failed.', [
            'status' => $response->status(),
            'error' => $error,
        ]);

        $parts = array_filter([
            $error['message'] ?? null,
            $error['error_user_title'] ?? null,
            $error['error_user_msg'] ?? null,
            $error['error_data']['details'] ?? null,
            isset($error['error_subcode']) ? "Subcode: {$error['error_subcode']}" : null,
            isset($error['fbtrace_id']) ? "Trace ID: {$error['fbtrace_id']}" : null,
        ]);

        return $parts !== [] ? implode(' | ', array_unique($parts)) : 'Unknown error';
    }
}
