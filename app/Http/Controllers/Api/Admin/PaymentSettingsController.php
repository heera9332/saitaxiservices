<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePaymentSettingsRequest;
use App\Support\PaymentSettings;
use Illuminate\Http\JsonResponse;

class PaymentSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(PaymentSettings::toAdminArray());
    }

    public function update(UpdatePaymentSettingsRequest $request): JsonResponse
    {
        PaymentSettings::save($request->validated());

        return $this->show();
    }
}
