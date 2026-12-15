<?php

namespace App\Services;

use App\DTOs\LoginDTO;
use App\Exceptions\InvalidCredentialsException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * @return array{token: string, token_type: string, user: User}
     */
    public function login(LoginDTO $dto): array
    {
        $user = User::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$dto->email])
            ->first();

        if (! $user instanceof User || ! Hash::check($dto->password, $user->password)) {
            throw new InvalidCredentialsException;
        }

        $token = $user->createToken('decameron-web')->plainTextToken;

        return [
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}
