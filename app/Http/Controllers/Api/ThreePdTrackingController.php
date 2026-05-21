<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ThreePdLeadSyncService;
use App\Services\ThreePdTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

class ThreePdTrackingController extends Controller
{
    public function __construct(
        private readonly ThreePdTrackingService $threePdService,
        private readonly ThreePdLeadSyncService $leadSyncService
    ) {}

    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'app' => 'internal-api',
        ]);
    }

    public function login(): JsonResponse
    {
        try {
            return response()->json($this->threePdService->login());
        } catch (Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    public function download(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'make',
                'start',
                'end',
                'branch_office',
            ]);

            return response()->json(
                $this->leadSyncService->responseFromLocal($filters)
            );
        } catch (Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    public function uploadDigitalLeads(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'digital_leads' => ['required', 'array'],
            'digital_leads.*.id_lead' => ['required', 'integer'],
            'digital_leads.*.status' => ['required', 'string'],
            'digital_leads.*.loss_reason' => ['required', 'string'],
            'digital_leads.*.first_attention_date' => ['required', 'string'],
            'digital_leads.*.assignment_date' => ['required', 'string'],
            'digital_leads.*.sales_person_id' => ['required', 'string'],
        ]);

        try {
            return response()->json(
                $this->threePdService->uploadDigitalLeads($validated['digital_leads'])
            );
        } catch (Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    public function uploadQuotations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'quotations' => ['required', 'array'],
            'quotations.*.id_quotation' => ['required', 'string'],
            'quotations.*.id_lead' => ['nullable', 'integer'],
            'quotations.*.identification_type' => ['required', 'string'],
            'quotations.*.identification_number' => ['required', 'string'],
            'quotations.*.sales_person_id' => ['required', 'string'],
            'quotations.*.lead_source' => ['required', 'string'],
            'quotations.*.campaign_source' => ['required', 'string'],
            'quotations.*.pay_method' => ['required', 'string'],
            'quotations.*.make' => ['required', 'string'],
            'quotations.*.product_name' => ['required', 'string'],
            'quotations.*.quotation_date' => ['required', 'string'],
            'quotations.*.unit_price' => ['required'],
            'quotations.*.accessories_price' => ['required'],
            'quotations.*.total_discounts' => ['required'],
            'quotations.*.email_address' => ['required', 'email'],
            'quotations.*.mobile_phone' => ['required', 'string'],
            'quotations.*.first_name' => ['required', 'string'],
            'quotations.*.last_name' => ['required', 'string'],
            'quotations.*.company_name' => ['required', 'string'],
            'quotations.*.version' => ['nullable', 'string'],
        ]);

        try {
            return response()->json(
                $this->threePdService->uploadQuotations($validated['quotations'])
            );
        } catch (Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    public function uploadBillings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'billings' => ['required', 'array'],
            'billings.*.id_lead' => ['nullable', 'integer'],
            'billings.*.id_quotation' => ['nullable', 'integer'],
            'billings.*.closing_date' => ['required', 'string'],
            'billings.*.sales_person_id' => ['required', 'string'],
            'billings.*.vin' => ['required', 'string'],
            'billings.*.invoice_number' => ['required', 'string'],
            'billings.*.delivery_date' => ['nullable', 'string'],
            'billings.*.email' => ['nullable', 'email'],
            'billings.*.phone' => ['nullable', 'string'],
            'billings.*.identification_number' => ['required', 'string'],
            'billings.*.identification_type' => ['required', 'string'],
            'billings.*.company_name' => ['required', 'string'],
            'billings.*.first_name' => ['required', 'string'],
            'billings.*.last_name' => ['required', 'string'],
            'billings.*.plate' => ['nullable', 'string'],
        ]);

        try {
            return response()->json(
                $this->threePdService->uploadBillings($validated['billings'])
            );
        } catch (Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    private function errorResponse(Throwable $e): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], $e instanceof InvalidArgumentException ? 422 : 500);
    }
}
