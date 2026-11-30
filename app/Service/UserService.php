<?php

namespace App\Service;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Pagination\CursorPaginator;

class UserService
{
    public function getUsers(int $perPage = 20): CursorPaginator
    {
        return User::with('tenant')->cursorPaginate($perPage);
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
