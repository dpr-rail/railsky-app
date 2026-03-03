<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ZLB SMS Service — sends PIN codes for ZLB-Befehl via configurable SMS providers.
 * Supported providers: twilio, vonage, sipgate, seven, custom
 */
class ZlbSmsService
{
    private array $config;

    public function __construct(private readonly Tenant $tenant)
    {
        $this->config = $tenant->zlb_sms_settings ?? [];
    }

    /**
     * Send a PIN to the given phone number.
     * Returns true on success, false on failure.
     */
    public function sendPin(string $phoneNumber, string $pin, string $trainNumber): bool
    {
        if (empty($this->config['provider'])) {
            Log::error('ZLB SMS: No provider configured for tenant', ['tenant_id' => $this->tenant->id]);

            return false;
        }

        $message = "ZLB-Befehl Zug {$trainNumber}: PIN {$pin}. Gültig ".($this->config['pin_validity_minutes'] ?? 15).' Min.';

        try {
            return match ($this->config['provider']) {
                'twilio' => $this->sendViaTwilio($phoneNumber, $message),
                'vonage' => $this->sendViaVonage($phoneNumber, $message),
                'sipgate' => $this->sendViaSipgate($phoneNumber, $message),
                'seven' => $this->sendViaSeven($phoneNumber, $message),
                'custom' => $this->sendViaCustomEndpoint($phoneNumber, $message),
                default => false,
            };
        } catch (\Throwable $e) {
            Log::error('ZLB SMS: Failed to send PIN', [
                'tenant_id' => $this->tenant->id,
                'provider' => $this->config['provider'],
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    // ========================================
    // Provider Implementations
    // ========================================

    private function sendViaTwilio(string $to, string $message): bool
    {
        $accountSid = $this->config['api_key'];
        $authToken = $this->config['api_secret'];
        $from = $this->config['sender_number'];

        $response = Http::withBasicAuth($accountSid, $authToken)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json", [
                'To' => $to,
                'From' => $from,
                'Body' => $message,
            ]);

        if ($response->successful()) {
            return true;
        }

        Log::warning('ZLB SMS Twilio error', ['status' => $response->status(), 'body' => $response->body()]);

        return false;
    }

    private function sendViaVonage(string $to, string $message): bool
    {
        $response = Http::post('https://rest.nexmo.com/sms/json', [
            'api_key' => $this->config['api_key'],
            'api_secret' => $this->config['api_secret'],
            'to' => $to,
            'from' => $this->config['sender_number'],
            'text' => $message,
        ]);

        $data = $response->json();
        if (isset($data['messages'][0]['status']) && $data['messages'][0]['status'] === '0') {
            return true;
        }

        Log::warning('ZLB SMS Vonage error', ['response' => $data]);

        return false;
    }

    private function sendViaSipgate(string $to, string $message): bool
    {
        $response = Http::withBasicAuth($this->config['api_key'], $this->config['api_secret'])
            ->post('https://api.sipgate.com/v2/sessions/sms', [
                'smsId' => $this->config['sender_number'],
                'recipient' => $to,
                'message' => $message,
            ]);

        if ($response->successful()) {
            return true;
        }

        Log::warning('ZLB SMS Sipgate error', ['status' => $response->status(), 'body' => $response->body()]);

        return false;
    }

    private function sendViaSeven(string $to, string $message): bool
    {
        $apiKey = $this->config['api_key'];
        $from = $this->config['sender_number'];

        $response = Http::withHeaders([
            'X-Api-Key' => $apiKey,
        ])->post('https://gateway.seven.io/api/sms', [
            'to' => $to,
            'text' => $message,
            'from' => $from,
        ]);

        if ($response->successful()) {
            return true;
        }

        Log::warning('ZLB SMS Seven error', ['status' => $response->status(), 'body' => $response->body()]);

        return false;
    }

    private function sendViaCustomEndpoint(string $to, string $message): bool
    {
        $endpoint = $this->config['custom_endpoint'] ?? null;
        if (! $endpoint) {
            return false;
        }

        $response = Http::post($endpoint, [
            'to' => $to,
            'message' => $message,
            'api_key' => $this->config['api_key'],
            'api_secret' => $this->config['api_secret'],
            'from' => $this->config['sender_number'],
        ]);

        if ($response->successful()) {
            return true;
        }

        Log::warning('ZLB SMS custom endpoint error', ['status' => $response->status(), 'body' => $response->body()]);

        return false;
    }

    // ========================================
    // Config Helpers
    // ========================================

    public function isConfigured(): bool
    {
        return ! empty($this->config['provider'])
            && ! empty($this->config['api_key'])
            && ! empty($this->config['sender_number']);
    }

    public function getPinLength(): int
    {
        return (int) ($this->config['pin_length'] ?? 6);
    }

    public function getPinValidityMinutes(): int
    {
        return (int) ($this->config['pin_validity_minutes'] ?? 15);
    }

    public static function forTenant(Tenant $tenant): self
    {
        return new self($tenant);
    }
}
