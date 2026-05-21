<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InternalApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class LeadForwardController extends Controller
{
    public function __construct(
        private readonly InternalApiClient $internalApi
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'local_id' => ['nullable', 'integer'],
            'nombres' => ['nullable', 'string', 'max:255'],
            'apellidos' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'celular' => ['nullable'],
            'documento_identidad' => ['nullable', 'string', 'max:255'],
            'tipo_doc' => ['nullable'],
            'marca_name' => ['nullable', 'string', 'max:255'],
            'modelo_name' => ['nullable', 'string', 'max:255'],
            'id_marca' => ['nullable'],
            'id_modelo' => ['nullable'],
            'id_tienda' => ['nullable'],
            'mensaje' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Lead payload invalido.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $payload = $validator->validated();
        $payload['source_url'] = env('SOURCE_URL', 'unknown');

        try {
            $response = $this->internalApi->forwardLead($payload);

            Log::info('Roberts lead forwarded to Internal API', [
                'local_id' => $payload['local_id'] ?? null,
                'email' => $payload['email'] ?? null,
                'response' => $response,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lead reenviado a Internal API.',
                'data' => $response['data'] ?? $response,
            ]);
        } catch (Throwable $e) {
            Log::error('Could not forward Roberts lead to Internal API', [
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
