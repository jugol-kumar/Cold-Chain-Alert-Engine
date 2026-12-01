<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WebhookEndpoint;
use Illuminate\Auth\Access\Response;

class WebhookEndpointPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'owner';
    }

    public function create(User $user): bool
    {
        return $user->role === 'owner';
    }

    public function view(User $user, WebhookEndpoint $webhookEndpoint): Response
    {
        return $this->ownerOnly($user, $webhookEndpoint);
    }

    public function update(User $user, WebhookEndpoint $webhookEndpoint): Response
    {
        return $this->ownerOnly($user, $webhookEndpoint);
    }

    public function delete(User $user, WebhookEndpoint $webhookEndpoint): Response
    {
        return $this->ownerOnly($user, $webhookEndpoint);
    }

    private function ownerOnly(User $user, WebhookEndpoint $webhookEndpoint): Response
    {
        if ($user->tenant_id !== $webhookEndpoint->tenant_id) {
            return Response::denyAsNotFound();
        }

        return $user->role === 'owner'
            ? Response::allow()
            : Response::deny();
    }
}
