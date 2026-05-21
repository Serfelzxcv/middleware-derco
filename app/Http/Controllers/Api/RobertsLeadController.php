<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RobertsLeadController extends Controller
{
    private const LOCAL_ID_OFFSET = 900000000000;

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
            'mensaje' => ['nullable', 'string'],
            'source_url' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Lead invalido.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $payload = $validator->validated();
        $localId = (int) ($payload['local_id'] ?? 0);
        $idLead = $localId > 0
            ? self::LOCAL_ID_OFFSET + $localId
            : self::LOCAL_ID_OFFSET + random_int(100000000, 999999999);

        $lead = Lead::query()->updateOrCreate(
            [
                'id_lead' => $idLead,
                'source_url' => $payload['source_url'] ?? Lead::ROBERTS_SOURCE_URL,
            ],
            [
                'external_dealer_id' => 'ROBERTS',
                'dealer_id' => (string) ($payload['id_tienda'] ?? '1'),
                'business_id' => 'DERCOCENTERROBERTS',
                'source_business_id' => 'DERCOCENTERROBERTS',
                'lead_source' => 'Web',
                'lead_temperature' => null,
                'original_source' => 'Cotizador dercocenterroberts',
                'purchase_intention' => $payload['mensaje'] ?? null,
                'make' => $payload['marca_name'] ?? null,
                'product_code' => (string) ($payload['id_modelo'] ?? ''),
                'lead_date_time' => now()->utc(),
                'identification_number' => $payload['documento_identidad'] ?? null,
                'identification_type' => (string) ($payload['tipo_doc'] ?? ''),
                'email_address' => $payload['email'] ?? null,
                'mobile_phone' => isset($payload['celular']) ? (string) $payload['celular'] : null,
                'first_name' => trim((string) ($payload['nombres'] ?? '')),
                'last_name' => trim((string) ($payload['apellidos'] ?? '')),
                'company_name' => trim(($payload['nombres'] ?? '') . ' ' . ($payload['apellidos'] ?? '')),
                'uploaded' => false,
                'branch_office_name' => 'DERCOCENTER ROBERTS',
                'internal_status' => 'received',
                'synced_at' => now()->utc(),
                'last_error' => null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead Roberts registrado.',
            'data' => [
                'id' => $lead->id,
                'id_lead' => $lead->id_lead,
                'source_url' => $lead->source_url,
            ],
        ]);
    }
}
