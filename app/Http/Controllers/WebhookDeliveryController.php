<?php

namespace App\Http\Controllers;

use App\Models\WebhookDelivery;
use App\Service\ResendWebhookService;
use Illuminate\Http\JsonResponse;

class WebhookDeliveryController extends Controller
{
    public function resend(WebhookDelivery $webhookDelivery, ResendWebhookService $service): JsonResponse
    {
        $service->resend($webhookDelivery);
        return $this->successResponse(message: 'Delivery queued for resend.');
    }
}
