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

    private ?string $lastError = null;

    public function __construct(private readonly Tenant $tenant)
    {
        $this->config = $tenant->zlb_sms_settings ?? [];
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * Send a PIN to the given phone number.
     * Returns true on success, false on failure (see getLastError() for details).
     */
    public function sendPin(string $phoneNumber, string $pin, string $trainNumber): bool
    {
        $this->lastError = null;

        if (empty($this->config['provider'])) {
            $this->lastError = 'Kein SMS-Provider konfiguriert.';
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
                'yeastar_tg100' => $this->sendViaYeastarTg100($phoneNumber, $message),
                'yeastar_tg100_ami' => $this->sendViaYeastarTg100Ami($phoneNumber, $message),
                'custom' => $this->sendViaCustomEndpoint($phoneNumber, $message),
                default => false,
            };
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $this->lastError = 'Verbindungsfehler: '.$this->sanitizeCurlError($e->getMessage());
            Log::error('ZLB SMS: Connection failed', [
                'tenant_id' => $this->tenant->id,
                'provider' => $this->config['provider'],
                'error' => $e->getMessage(),
            ]);

            return false;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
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

        $this->lastError = "Twilio HTTP {$response->status()}: {$response->body()}";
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

        $vonageError = $data['messages'][0]['error-text'] ?? $response->body();
        $this->lastError = "Vonage: {$vonageError}";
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

        $this->lastError = "Sipgate HTTP {$response->status()}: {$response->body()}";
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

        $this->lastError = "Seven HTTP {$response->status()}: {$response->body()}";
        Log::warning('ZLB SMS Seven error', ['status' => $response->status(), 'body' => $response->body()]);

        return false;
    }

    private function sendViaYeastarTg100(string $to, string $message): bool
    {
        $host = $this->config['yeastar_host'] ?? null;
        $httpPort = (int) ($this->config['yeastar_http_port'] ?? 88);
        $gsmPort = (int) ($this->config['yeastar_gsm_port'] ?? 1);
        $login = $this->config['api_key'];
        $password = $this->config['api_secret'];

        if (! $host) {
            $this->lastError = 'Yeastar TG100: Kein Host konfiguriert.';
            Log::error('ZLB SMS Yeastar TG100: No host configured', ['tenant_id' => $this->tenant->id]);

            return false;
        }

        // Yeastar TG100 uses HTTP/0.9 — it sends the response body but never closes the connection.
        // cURL therefore times out waiting for EOF. We use a raw socket instead:
        // send the GET request, read whatever arrives within 3 seconds, then close ourselves.
        $query = http_build_query([
            'account' => $login,
            'password' => $password,
            'port' => $gsmPort,
            'destination' => $to,
            'content' => $message,
        ]);
        $path = "/cgi/WebCGI?1500101={$query}";

        $socket = @fsockopen($host, $httpPort, $errno, $errstr, 5);
        if (! $socket) {
            $this->lastError = "Yeastar TG100: Verbindung fehlgeschlagen ({$errno}: {$errstr})";
            Log::error('ZLB SMS Yeastar TG100: Socket connect failed', [
                'tenant_id' => $this->tenant->id,
                'host' => $host,
                'port' => $httpPort,
                'errno' => $errno,
                'errstr' => $errstr,
            ]);

            return false;
        }

        stream_set_timeout($socket, 3);

        fwrite($socket, "GET {$path} HTTP/1.0\r\nHost: {$host}\r\nConnection: close\r\n\r\n");

        $raw = '';
        while (! feof($socket)) {
            $chunk = fread($socket, 1024);
            if ($chunk === false) {
                break;
            }
            $raw .= $chunk;
            if (stream_get_meta_data($socket)['timed_out']) {
                break;
            }
        }
        fclose($socket);

        // Strip HTTP response headers — server may use \r\n or \n line endings
        $body = trim(preg_replace('/\A.*?(\r\n\r\n|\n\n)/s', '', $raw) ?: $raw);

        // Response is AMI-style: "Response: Success" or "Response: Error\nMessage: ..."
        // The TG100 sometimes closes the connection immediately after accepting the request
        // without sending any body — treat an empty body as success.
        if ($body === '' || str_contains($body, 'Response: Success')) {
            return true;
        }

        // Extract Message field if present
        $errorMsg = null;
        if (preg_match('/^Message:\s*(.+)$/m', $body, $m)) {
            $errorMsg = trim($m[1]);
        }
        $this->lastError = 'Yeastar TG100: '.($errorMsg ?? $body);
        Log::warning('ZLB SMS Yeastar TG100 error', ['body' => $body]);

        return false;
    }

    /**
     * Send SMS via Yeastar TG100 Asterisk Manager Interface (AMI) on port 5038.
     * Use this when the HTTP CGI API is not available or port 5038 is the only open port.
     */
    private function sendViaYeastarTg100Ami(string $to, string $message): bool
    {
        $host = $this->config['yeastar_host'] ?? null;
        $amiPort = (int) ($this->config['yeastar_http_port'] ?? 5038);
        $gsmPort = (int) ($this->config['yeastar_gsm_port'] ?? 1);
        $username = $this->config['api_key'];
        $secret = $this->config['api_secret'];

        if (! $host) {
            $this->lastError = 'Yeastar TG100 AMI: Kein Host konfiguriert.';

            return false;
        }

        $socket = @fsockopen($host, $amiPort, $errno, $errstr, 5);
        if (! $socket) {
            $this->lastError = "Yeastar TG100 AMI: Verbindung fehlgeschlagen ({$errno}: {$errstr})";
            Log::error('ZLB SMS Yeastar TG100 AMI: Socket connect failed', [
                'tenant_id' => $this->tenant->id,
                'host' => $host,
                'port' => $amiPort,
                'errno' => $errno,
                'errstr' => $errstr,
            ]);

            return false;
        }

        stream_set_timeout($socket, 5);

        // Read AMI greeting: "Asterisk Call Manager/X.X"
        fgets($socket);

        // Login
        fwrite($socket, "Action: Login\r\nUsername: {$username}\r\nSecret: {$secret}\r\n\r\n");
        $loginResponse = $this->amiReadResponse($socket);

        if (! str_contains($loginResponse, 'Response: Success')) {
            fclose($socket);
            $this->lastError = 'Yeastar TG100 AMI: Login fehlgeschlagen — Zugangsdaten prüfen.';
            Log::warning('ZLB SMS Yeastar TG100 AMI: Login failed', ['response' => $loginResponse]);

            return false;
        }

        // Send SMS
        $actionId = uniqid('zlb_');
        fwrite($socket, implode("\r\n", [
            'Action: smscommand',
            "ActionID: {$actionId}",
            "Port: {$gsmPort}",
            "Destination: {$to}",
            "Content: {$message}",
            '', '',
        ]));

        $smsResponse = $this->amiReadResponse($socket);

        // Logout
        fwrite($socket, "Action: Logoff\r\n\r\n");
        fclose($socket);

        if (str_contains($smsResponse, 'Response: Success')) {
            return true;
        }

        $errorMsg = $this->amiExtractField($smsResponse, 'Message') ?? $smsResponse;
        $this->lastError = "Yeastar TG100 AMI: {$errorMsg}";
        Log::warning('ZLB SMS Yeastar TG100 AMI: SMS failed', ['response' => $smsResponse]);

        return false;
    }

    /** Read one AMI response block (ends with blank line). */
    private function amiReadResponse($socket): string
    {
        $response = '';
        while (! feof($socket)) {
            $line = fgets($socket);
            if ($line === false || stream_get_meta_data($socket)['timed_out']) {
                break;
            }
            $response .= $line;
            if (trim($line) === '') {
                break;
            }
        }

        return $response;
    }

    /** Extract a field value from an AMI response block. */
    private function amiExtractField(string $response, string $field): ?string
    {
        if (preg_match('/^'.preg_quote($field, '/').':\s*(.+)$/m', $response, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    private function sendViaCustomEndpoint(string $to, string $message): bool
    {
        $endpoint = $this->config['custom_endpoint'] ?? null;
        if (! $endpoint) {
            $this->lastError = 'Custom Endpoint: Keine URL konfiguriert.';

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

        $this->lastError = "Custom Endpoint HTTP {$response->status()}: {$response->body()}";
        Log::warning('ZLB SMS custom endpoint error', ['status' => $response->status(), 'body' => $response->body()]);

        return false;
    }

    // ========================================
    // Helpers
    // ========================================

    /**
     * Strip URLs (which may contain credentials) from cURL error messages.
     * "cURL error 7: Failed to connect to X port Y … for http://user:pass@host" → "cURL error 7: Failed to connect to X port Y"
     */
    private function sanitizeCurlError(string $message): string
    {
        // Remove " for http(s)://..." suffix
        $msg = preg_replace('/ for https?:\/\/\S+/', '', $message) ?? $message;
        // Remove "(see https://curl.haxx.se/...)" reference
        $msg = preg_replace('/\s*\(see https?:\/\/[^)]+\)/', '', $msg) ?? $msg;

        return trim($msg);
    }

    // ========================================
    // Config Helpers
    // ========================================

    public function isConfigured(): bool
    {
        if (empty($this->config['provider']) || empty($this->config['api_key'])) {
            return false;
        }

        if (in_array($this->config['provider'], ['yeastar_tg100', 'yeastar_tg100_ami'])) {
            return ! empty($this->config['yeastar_host']) && ! empty($this->config['api_secret']);
        }

        return ! empty($this->config['sender_number']);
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

    /**
     * Create instance using an arbitrary config array (e.g. unsaved form values).
     */
    public static function fromRawConfig(Tenant $tenant, array $config): self
    {
        $instance = new self($tenant);
        $instance->config = $config;

        return $instance;
    }
}
