<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InternalApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PostventaLeadForwardController extends Controller
{
    public function __construct(
        private readonly InternalApiClient $internalApi
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'local_id' => ['nullable', 'integer'],
            'nombres' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'consulta' => ['nullable', 'string'],
            'source_url' => ['nullable', 'string', 'max:255'],
            'centro_atencion' => ['nullable', 'string', 'max:255'],
            'correo_centro' => ['nullable', 'email', 'max:255'],
            'acepta_terminos' => ['nullable', 'boolean'],
            'acepta_politica' => ['nullable', 'boolean'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'user_agent' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Lead de postventa invalido.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $payload = $validator->validated();
        $payload['source_url'] = $payload['source_url'] ?? env('POSTVENTA_SOURCE_URL', 'unknown');

        try {
            $response = $this->internalApi->forwardContactLead($payload);

            Log::info('Roberts postventa lead forwarded to Internal API', [
                'local_id' => $payload['local_id'] ?? null,
                'email' => $payload['email'] ?? null,
                'response' => $response,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lead de postventa reenviado a Internal API.',
                'data' => $response['data'] ?? $response,
            ]);
        } catch (Throwable $e) {
            Log::error('Could not forward Roberts postventa lead to Internal API', [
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
