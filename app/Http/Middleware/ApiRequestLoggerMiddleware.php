<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ApiRequestLoggerMiddleware
{
    /**
     * Handle an incoming request and log it to api_request_logs table
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        $response = $next($request);

        $endTime = microtime(true);
        $responseTimeMs = round(($endTime - $startTime) * 1000);

        // Log the request asynchronously (don't block response)
        $this->logRequest($request, $response, $responseTimeMs);

        return $response;
    }

    /**
     * Log API request to database
     */
    protected function logRequest(Request $request, Response $response, int $responseTimeMs): void
    {
        try {
            DB::table('api_request_logs')->insert([
                // No tenant_id - this table is in tenant database
                'user_id' => $request->user()?->id,
                'api_key_id' => $request->attributes->get('api_key_id'), // Set by ApiKeyAuth middleware
                'method' => $request->method(),
                'endpoint' => $request->path(),
                'ip_address' => $request->ip(),
                'status_code' => $response->getStatusCode(),
                'response_time_ms' => $responseTimeMs,
                'user_agent' => $request->userAgent(),
                'request_payload' => $this->sanitizePayload($request->except(['password', 'password_confirmation'])),
                'response_payload' => $this->getResponsePayload($response),
                'error_message' => $response->getStatusCode() >= 400 ? $this->getErrorMessage($response) : null,
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Don't fail the request if logging fails
            \Log::error('Failed to log API request: '.$e->getMessage());
        }
    }

    /**
     * Sanitize request payload (remove sensitive data)
     */
    protected function sanitizePayload(array $data): ?string
    {
        if (empty($data)) {
            return null;
        }

        // Remove sensitive fields
        $sanitized = array_diff_key($data, array_flip([
            'password',
            'password_confirmation',
            'api_key',
            'token',
            'google2fa_secret',
        ]));

        return json_encode($sanitized);
    }

    /**
     * Extract response payload, stripping sensitive fields like auth tokens.
     */
    protected function getResponsePayload(Response $response): ?string
    {
        $content = $response->getContent();

        if (empty($content)) {
            return null;
        }

        // Sanitize JSON responses to remove auth tokens before storing
        $decoded = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $sensitiveKeys = ['token', 'plainTextToken', 'access_token', 'refresh_token', 'secret'];
            array_walk_recursive($decoded, function (&$value, $key) use ($sensitiveKeys) {
                if (in_array($key, $sensitiveKeys, true)) {
                    $value = '[REDACTED]';
                }
            });
            $content = json_encode($decoded);
        }

        // Only log first 5000 characters to avoid huge logs
        if (strlen($content) > 5000) {
            $content = substr($content, 0, 5000).'... (truncated)';
        }

        return $content;
    }

    /**
     * Extract error message from response
     */
    protected function getErrorMessage(Response $response): ?string
    {
        $content = $response->getContent();

        try {
            $data = json_decode($content, true);

            return $data['message'] ?? $data['error'] ?? null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
