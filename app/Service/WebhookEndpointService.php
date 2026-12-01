<?php

namespace App\Service;

use App\Models\WebhookEndpoint;
use Illuminate\Contracts\Pagination\CursorPaginator;

class WebhookEndpointService
{
    public function getEndpoints(int $perPage): CursorPaginator
    {
        return WebhookEndpoint::query()
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();
    }

    public function updateOrCreate(array $data, WebhookEndpoint $webhookEndpoint = null): WebhookEndpoint
    {
        if(empty($webhookEndpoint)){
            $webhookEndpoint = new WebhookEndpoint();
        }
        $webhookEndpoint->fill($data);
        $webhookEndpoint->save();
        return $webhookEndpoint->fresh();
    }

    public function delete(WebhookEndpoint $webhookEndpoint): void
    {
        $webhookEndpoint->delete();
    }
}
