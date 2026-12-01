<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Service\UserService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(protected UserService $userService)
    {
    }

    public function index(Request $request)
    {
        return UserResource::collection($this->userService->getUsers($request->user()->tenant, $request->input('per_page', 20)));
    }

    public function store(UserRequest $request)
    {
        return UserResource::make($this->userService->createOrUpdate(['tenant_id' => $request->user()->tenant_id, ...$request->validated()]));
    }

    public function show(User $user)
    {
        return UserResource::make($user->load('tenant'));
    }

    public function update(UserRequest $request, User $user)
    {
        return UserResource::make($this->userService->createOrUpdate($request->validated(), $user));
    }

    public function destroy(User $user)
    {
        $user->delete();
        return response()->noContent();
    }
}
