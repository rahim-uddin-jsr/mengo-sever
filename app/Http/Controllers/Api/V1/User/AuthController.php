<?php

namespace App\Http\Controllers\Api\V1\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\User\UserLoginRequest;
use App\Http\Requests\Api\V1\User\UserRegisterRequest;
use App\Models\User;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(UserRegisterRequest $request)
    {
        $data = $request->validated();
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $token = $user->createToken('user-api', ['user:*'])->plainTextToken;

        return ApiResponse::success(
            'Registration successful',
            ['token' => $token, 'user' => $user],
            201
        );
    }

    public function login(UserLoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return ApiResponse::error('Invalid credentials', 401, [
                'errors' => ['email' => ['The provided credentials are incorrect.']]
            ]);
        }

        $token = $user->createToken('user-api', ['user:*'])->plainTextToken;

        return ApiResponse::success(
            'Login successful',
            ['token' => $token, 'user' => $user]
        );
    }

    public function me(Request $request)
    {
        return ApiResponse::success('Data got successfully', $request->user(),200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return ApiResponse::success('Logged out');
    }

    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();
        return ApiResponse::success('Logged out from all devices');
    }
}
