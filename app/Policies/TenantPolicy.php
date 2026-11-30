<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Tenant $tenant): Response
    {
        return $this->ownData($user, $tenant);
    }

    public function update(User $user, Tenant $tenant): Response
    {
        return $this->ownData($user, $tenant);
    }

    public function delete(User $user, Tenant $tenant): Response
    {
        return $this->ownData($user, $tenant);
    }

    private function ownData(User $user, Tenant $tenant): Response
    {
        if ($user->tenant_id !== $tenant->id) {
            return Response::denyAsNotFound();
        }
        return $user->role === 'owner' ? Response::allow() : Response::deny();
    }
}
