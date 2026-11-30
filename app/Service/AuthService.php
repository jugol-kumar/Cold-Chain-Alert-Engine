<?php

namespace App\Service;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function login(string $email, string $password): array
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        $token = $user->createToken('api', ['*'], now()->addDays(7))->plainTextToken;
        return [$user->load('tenant'), $token];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}
