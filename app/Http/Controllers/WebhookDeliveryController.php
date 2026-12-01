<?php

namespace App\Http\Controllers;

use App\Models\WebhookDelivery;
use App\Service\ResendWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookDeliveryController extends Controller
{
    public function resend(WebhookDelivery $webhookDelivery, ResendWebhookService $service): JsonResponse
    {
        $service->resend($webhookDelivery);
        return $this->successResponse(message: 'Delivery queued for resend.');
    }

    function verifyWebhookHmac(Request $request)
    {
        //
    }
}
