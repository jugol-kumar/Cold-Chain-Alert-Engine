<?php

namespace App\Policies;

use App\Models\Sensor;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SensorPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Sensor $sensor): Response
    {
        return $this->ownerOnly($user, $sensor);
    }

    public function create(User $user): bool
    {
        return $user->role === 'owner';
    }

    public function update(User $user, Sensor $sensor): Response
    {
        return $this->ownerOnly($user, $sensor);
    }

    public function delete(User $user, Sensor $sensor): Response
    {
        return $this->ownerOnly($user, $sensor);
    }

    private function ownerOnly(User $user, Sensor $sensor): Response
    {
        if ($user->tenant_id !== $sensor->tenant_id) {
            return Response::denyAsNotFound();
        }

        return $user->role === 'owner'
            ? Response::allow()
            : Response::deny();
    }
}
