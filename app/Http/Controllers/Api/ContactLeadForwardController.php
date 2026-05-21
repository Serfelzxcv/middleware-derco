<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InternalApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class ContactLeadForwardController extends Controller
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
            'acepta_terminos' => ['nullable', 'boolean'],
            'acepta_politica' => ['nullable', 'boolean'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'user_agent' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Lead de contacto invalido.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $payload = $validator->validated();
        $payload['source_url'] = $payload['source_url'] ?? env('CONTACT_SOURCE_URL', 'https://dercocenterroberts.pe/contacto');

        try {
            $response = $this->internalApi->forwardContactLead($payload);

            Log::info('Roberts contact lead forwarded to Internal API', [
                'local_id' => $payload['local_id'] ?? null,
                'email' => $payload['email'] ?? null,
                'response' => $response,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lead de contacto reenviado a Internal API.',
                'data' => $response['data'] ?? $response,
            ]);
        } catch (Throwable $e) {
            Log::error('Could not forward Roberts contact lead to Internal API', [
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
