<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $configuredEmail = (string) env('THREE_PD_EMAIL');
        $configuredPassword = (string) env('THREE_PD_PASSWORD');

        if (!$this->matchesConfiguredCredentials($credentials, $configuredEmail, $configuredPassword)) {
            throw ValidationException::withMessages([
                'email' => ['Credenciales invalidas.'],
            ]);
        }

        $user = User::query()->updateOrCreate(
            ['email' => $configuredEmail],
            [
                'name' => env('INTERNAL_API_USER_NAME', 'Internal API'),
                'password' => Hash::make($configuredPassword),
            ]
        );

        $token = $user->createToken(
            'internal-api',
            ['3pd:read', '3pd:write'],
            now()->addMinutes((int) env('INTERNAL_API_TOKEN_TTL_MINUTES', 1440))
        );

        return response()->json([
            'success' => true,
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'expires_at' => optional($token->accessToken->expires_at)->toISOString(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Token revocado correctamente.',
        ]);
    }

    private function matchesConfiguredCredentials(array $credentials, string $email, string $password): bool
    {
        return $email !== ''
            && $password !== ''
            && hash_equals($email, (string) $credentials['email'])
            && hash_equals($password, (string) $credentials['password']);
    }
}
