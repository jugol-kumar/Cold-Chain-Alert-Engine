<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function viewAny(User $authUser): bool
    {
        return true;
    }

    public function view(User $authUser, User $user): Response
    {
        return $authUser->tenant_id === $user->tenant_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $authUser): bool
    {
        return $authUser->role === 'owner';
    }

    public function update(User $authUser, User $user): Response
    {
        return $this->ownerOnly($authUser, $user);
    }

    public function delete(User $authUser, User $user): Response
    {
        return $this->ownerOnly($authUser, $user);
    }

    private function ownerOnly(User $authUser, User $user): Response
    {
        if ($authUser->tenant_id !== $user->tenant_id) {
            return Response::denyAsNotFound();
        }

        return $authUser->role === 'owner'
            ? Response::allow()
            : Response::deny();
    }
}
