<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\ApiAuthService;
use Illuminate\Http\JsonResponse;

class LoginController extends Controller
{
    public function __construct(private ApiAuthService $authService)
    {
        //
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'] ?? 'Login successful', ...($result['status'] ? [
            'access_token' => $result['access_token'],
            'token_type' => $result['token_type'],
            'user' => new UserResource($result['user']),
            ] : []),
        ], $result['http_status'] ?? 200);
    }
}
