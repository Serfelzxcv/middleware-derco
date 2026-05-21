<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InternalApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class TestdriveLeadForwardController extends Controller
{
    public function __construct(
        private readonly InternalApiClient $internalApi
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'local_id' => ['nullable', 'integer'],
            'fecha_test_drive' => ['required', 'date'],
            'marca_ids' => ['nullable', 'array'],
            'marca_ids.*' => ['integer'],
            'marca_names' => ['nullable', 'string', 'max:255'],
            'nombres' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'consulta' => ['nullable', 'string'],
            'acepta_terminos' => ['nullable', 'boolean'],
            'acepta_politica' => ['nullable', 'boolean'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'user_agent' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Lead de testdrive invalido.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $payload = $validator->validated();
        $payload['source_url'] = env('TESTDRIVE_SOURCE_URL', 'https://dercocenterroberts.pe/testdrive');

        try {
            $response = $this->internalApi->forwardTestdriveLead($payload);

            Log::info('Roberts testdrive lead forwarded to Internal API', [
                'local_id' => $payload['local_id'] ?? null,
                'email' => $payload['email'] ?? null,
                'response' => $response,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lead de testdrive reenviado a Internal API.',
                'data' => $response['data'] ?? $response,
            ]);
        } catch (Throwable $e) {
            Log::error('Could not forward Roberts testdrive lead to Internal API', [
                'error' => $e->getMessage(),
                'payload' => $payload,
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 502);
        }
    }
}
