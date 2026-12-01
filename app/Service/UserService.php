<?php

namespace App\Service;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Pagination\CursorPaginator;

class UserService
{
    public function getUsers(Tenant $tenant, int $perPage = 20): CursorPaginator
    {
        return $tenant->users()
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();
    }

    public function createOrUpdate(array $data, User $user = null): User
    {
        if(!$user){
            $user = new User();
        }

        $user->fill($data);
        $user->save();

        return $user->fresh();
    }
}
