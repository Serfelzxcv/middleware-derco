<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InternalApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class SeminuevoSellLeadForwardController extends Controller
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
            'tipo_documento' => ['required', 'string', 'max:50'],
            'numero_documento' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'celular' => ['nullable', 'string', 'max:50'],
            'combustible' => ['nullable', 'string', 'max:100'],
            'marca' => ['nullable', 'string', 'max:100'],
            'modelo' => ['nullable', 'string', 'max:100'],
            'anio' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'kilometraje' => ['nullable', 'string', 'max:50'],
            'transmision' => ['nullable', 'string', 'max:100'],
            'comentarios' => ['nullable', 'string'],
            'acepta_terminos' => ['nullable', 'boolean'],
            'acepta_politica' => ['nullable', 'boolean'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'user_agent' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Lead de venta seminuevo invalido.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $payload = $validator->validated();
        $payload['source_url'] = env('SEMINUEVO_SELL_SOURCE_URL', 'https://dercocenterroberts.pe/seminuevo/vender');

        try {
            $response = $this->internalApi->forwardSeminuevoSellLead($payload);

            Log::info('Roberts seminuevo sell lead forwarded to Internal API', [
                'local_id' => $payload['local_id'] ?? null,
                'email' => $payload['email'] ?? null,
                'response' => $response,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lead de venta seminuevo reenviado a Internal API.',
                'data' => $response['data'] ?? $response,
            ]);
        } catch (Throwable $e) {
            Log::error('Could not forward Roberts seminuevo sell lead to Internal API', [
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
