<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteService
{
    protected ?string $token;

    protected string $apiUrl;

    public function __construct()
    {
        $this->token = config('services.fonnte.token');
        $this->apiUrl = config('services.fonnte.api_url', 'https://api.fonnte.com');
    }

    /**
     * Send WhatsApp message to target phone number.
     */
    public function sendMessage(string $target, string $message): array
    {
        if (empty($this->token)) {
            return [
                'status' => false,
                'message' => 'Fonnte token is not configured.',
            ];
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'Authorization' => $this->token,
                ])
                ->post("{$this->apiUrl}/send", [
                    'target' => $target,
                    'message' => $message,
                ]);

            $json = $response->json();

            Log::info('Fonnte send response', [
                'target' => $target,
                'status' => $response->status(),
                'response' => $json,
            ]);

            return is_array($json) ? $json : [
                'status' => $response->successful(),
                'raw' => $response->body(),
            ];
        } catch (\Throwable $e) {
            Log::error('Fonnte send error: '.$e->getMessage());

            return [
                'status' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get device connection status from Fonnte.
     */
    public function getDeviceStatus(): array
    {
        if (empty($this->token)) {
            return [
                'status' => false,
                'message' => 'Fonnte token is missing.',
            ];
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => $this->token,
                ])
                ->post("{$this->apiUrl}/device");

            return $response->json() ?? ['status' => false];
        } catch (\Throwable $e) {
            return [
                'status' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
