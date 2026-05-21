<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class InternalApiClient
{
    private string $baseUrl;
    private string $email;
    private string $password;
    private int $timeout;
    private bool $verifySsl;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) env('INTERNAL_API_BASE_URL'), '/');
        $this->email = (string) env('INTERNAL_API_EMAIL');
        $this->password = (string) env('INTERNAL_API_PASSWORD');
        $this->timeout = (int) env('INTERNAL_API_TIMEOUT', 20);
        $this->verifySsl = filter_var(env('INTERNAL_API_VERIFY_SSL', true), FILTER_VALIDATE_BOOL);
    }

    public function forwardLead(array $payload): array
    {
        $response = $this->http()
            ->withToken($this->token())
            ->post($this->baseUrl . '/roberts/leads', $payload);

        if ($response->status() === 401) {
            $this->forgetToken();

            $response = $this->http()
                ->withToken($this->token())
                ->post($this->baseUrl . '/roberts/leads', $payload);
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'Internal API rejected lead. Status: ' . $response->status() . ' Body: ' . $response->body()
            );
        }

        return $response->json() ?? [];
    }

    public function forwardContactLead(array $payload): array
    {
        $response = $this->http()
            ->withToken($this->token())
            ->post($this->baseUrl . '/roberts/contact-leads', $payload);

        if ($response->status() === 401) {
            $this->forgetToken();

            $response = $this->http()
                ->withToken($this->token())
                ->post($this->baseUrl . '/roberts/contact-leads', $payload);
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'Internal API rejected contact lead. Status: ' . $response->status() . ' Body: ' . $response->body()
            );
        }

        return $response->json() ?? [];
    }

    public function forwardTestdriveLead(array $payload): array
    {
        $response = $this->http()
            ->withToken($this->token())
            ->post($this->baseUrl . '/roberts/testdrive-leads', $payload);

        if ($response->status() === 401) {
            $this->forgetToken();

            $response = $this->http()
                ->withToken($this->token())
                ->post($this->baseUrl . '/roberts/testdrive-leads', $payload);
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'Internal API rejected testdrive lead. Status: ' . $response->status() . ' Body: ' . $response->body()
            );
        }

        return $response->json() ?? [];
    }

    public function forwardSeminuevoSellLead(array $payload): array
    {
        $response = $this->http()
            ->withToken($this->token())
            ->post($this->baseUrl . '/roberts/seminuevo-sell-leads', $payload);

        if ($response->status() === 401) {
            $this->forgetToken();

            $response = $this->http()
                ->withToken($this->token())
                ->post($this->baseUrl . '/roberts/seminuevo-sell-leads', $payload);
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'Internal API rejected seminuevo sell lead. Status: ' . $response->status() . ' Body: ' . $response->body()
            );
        }

        return $response->json() ?? [];
    }

    public function forwardInternalAsesorLead(array $payload): array
    {
        $response = $this->http()
            ->withToken($this->token())
            ->post($this->baseUrl . '/roberts/internal-asesor-leads', $payload);

        if ($response->status() === 401) {
            $this->forgetToken();

            $response = $this->http()
                ->withToken($this->token())
                ->post($this->baseUrl . '/roberts/internal-asesor-leads', $payload);
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'Internal API rejected internal asesor lead. Status: ' . $response->status() . ' Body: ' . $response->body()
            );
        }

        return $response->json() ?? [];
    }

    private function token(): string
    {
        return Cache::remember('internal_api_access_token', now()->addMinutes((int) env('INTERNAL_API_TOKEN_CACHE_MINUTES', 60)), function () {
            $this->ensureConfigured();

            $response = $this->http()->post($this->baseUrl . '/login', [
                'email' => $this->email,
                'password' => $this->password,
            ]);

            if (!$response->successful()) {
                throw new RuntimeException(
                    'Could not authenticate with Internal API. Status: ' . $response->status()
                );
            }

            $token = $response->json('access_token');

            if (!$token) {
                throw new RuntimeException('Internal API login did not return access_token.');
            }

            return $token;
        });
    }

    private function forgetToken(): void
    {
        Cache::forget('internal_api_access_token');
    }

    private function http(): PendingRequest
    {
        $request = Http::timeout($this->timeout)
            ->acceptJson()
            ->asJson();

        return $this->verifySsl ? $request : $request->withoutVerifying();
    }

    private function ensureConfigured(): void
    {
        $missing = [];

        foreach ([
            'INTERNAL_API_BASE_URL' => $this->baseUrl,
            'INTERNAL_API_EMAIL' => $this->email,
            'INTERNAL_API_PASSWORD' => $this->password,
        ] as $key => $value) {
            if ($value === '') {
                $missing[] = $key;
            }
        }

        if ($missing !== []) {
            throw new RuntimeException('Missing middleware env vars: ' . implode(', ', $missing));
        }
    }
}
