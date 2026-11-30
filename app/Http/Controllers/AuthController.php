<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Service\AuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{

    public function __construct(protected AuthService $authService)
    {
    }

    public function login(LoginRequest $request)
    {
        [$user, $token] = $this->authService->login(
            $request->validated('email'),
            $request->validated('password'),
        );

        return UserResource::make($user)->additional([
            'success' => true,
            'message' => 'Logged in successfully.',
            'meta' => ['token' => $token, 'token_type' => 'Bearer'],
        ]);
    }

    public function logout(Request $request)
    {
        $this->authService->logout($request->user());
    }
}
