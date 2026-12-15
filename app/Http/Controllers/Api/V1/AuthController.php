<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\LoginDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        /** @var array{email: string, password: string} $validated */
        $validated = $request->validated();
        $result = $this->authService->login(LoginDTO::fromArray($validated));

        return response()->json([
            'token' => $result['token'],
            'token_type' => $result['token_type'],
            'user' => (new UserResource($result['user']))->resolve(),
        ], 200);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => (new UserResource($user))->resolve(),
        ], 200);
    }

    public function logout(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->authService->logout($user);

        return response()->noContent();
    }
}
