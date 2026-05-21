<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InternalApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class InternalAsesorLeadForwardController extends Controller
{
    public function __construct(
        private readonly InternalApiClient $internalApi
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'quotation_id' => ['required', 'integer'],
            'source_url' => ['nullable', 'string', 'max:255'],
            'source_system' => ['nullable', 'string', 'max:255'],
            'operation' => ['nullable', 'string', 'max:20'],
            'quotation_date' => ['nullable', 'date'],
            'quotation_created_at' => ['nullable', 'date'],
            'created_by_user_id' => ['nullable', 'integer'],
            'store_id' => ['nullable', 'integer'],
            'advisor_id' => ['nullable', 'integer'],
            'advisor_name' => ['nullable', 'string', 'max:255'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_document' => ['nullable', 'string', 'max:50'],
            'customer_birthdate' => ['nullable', 'date'],
            'customer_type' => ['nullable', 'string', 'max:50'],
            'customer_sex' => ['nullable', 'string', 'max:5'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'company_ruc' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:520'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:120'],
            'mobile_phone' => ['nullable', 'string', 'max:120'],
            'brand_id' => ['nullable', 'integer'],
            'model_id' => ['nullable', 'integer'],
            'version_id' => ['nullable', 'integer'],
            'other_version' => ['nullable', 'string', 'max:255'],
            'manufacturing_year' => ['nullable', 'integer'],
            'color' => ['nullable', 'string', 'max:255'],
            'payment_method_id' => ['nullable', 'integer'],
            'total_price' => ['nullable', 'numeric'],
            'exchange_rate' => ['nullable', 'numeric'],
            'question_01' => ['nullable', 'string'],
            'question_02' => ['nullable', 'string'],
            'question_03' => ['nullable', 'string'],
            'question_04' => ['nullable', 'string'],
            'question_05' => ['nullable', 'string'],
            'question_06_budget' => ['nullable', 'numeric'],
            'question_07_interest' => ['nullable', 'string', 'max:5'],
            'question_08_source' => ['nullable', 'string'],
            'question_09_improvements' => ['nullable', 'string'],
            'question_10_benefits' => ['nullable', 'string'],
            'is_lead' => ['nullable', 'boolean'],
            'testdrive' => ['nullable', 'boolean'],
            'observation' => ['nullable', 'string'],
            'raw_payload' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Lead interno de asesor invalido.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $payload = $validator->validated();
        $payload['source_url'] = $payload['source_url'] ?? env('INTERNAL_ASESOR_SOURCE_URL', 'https://gruporoberts.pe/cotizadoradmin/nueva-cotizacion-vehiculo');
        $payload['source_system'] = $payload['source_system'] ?? 'gruporoberts_cotizador';
        $payload['raw_payload'] = $payload['raw_payload'] ?? $request->all();

        try {
            $response = $this->internalApi->forwardInternalAsesorLead($payload);

            Log::info('Internal asesor lead forwarded to Internal API', [
                'quotation_id' => $payload['quotation_id'],
                'response' => $response,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lead interno de asesor reenviado a Internal API.',
                'data' => $response['data'] ?? $response,
            ]);
        } catch (Throwable $e) {
            Log::error('Could not forward internal asesor lead to Internal API', [
                'quotation_id' => $payload['quotation_id'] ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 502);
        }
    }
}
