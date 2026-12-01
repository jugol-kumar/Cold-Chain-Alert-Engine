<?php

namespace App\Policies;

use App\Models\AlertRule;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AlertRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'owner';
    }

    public function create(User $user): bool
    {
        return $user->role === 'owner';
    }

    public function view(User $user, AlertRule $alertRule): Response
    {
        return $this->ownerOnly($user, $alertRule);
    }

    public function update(User $user, AlertRule $alertRule): Response
    {
        return $this->ownerOnly($user, $alertRule);
    }

    public function delete(User $user, AlertRule $alertRule): Response
    {
        return $this->ownerOnly($user, $alertRule);
    }

    private function ownerOnly(User $user, AlertRule $alertRule): Response
    {
        if ($user->tenant_id !== $alertRule->tenant_id) {
            return Response::denyAsNotFound();
        }

        return $user->role === 'owner'
            ? Response::allow()
            : Response::deny();
    }
}
