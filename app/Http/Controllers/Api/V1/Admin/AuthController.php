<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\AdminLoginRequest;
use App\Models\Admin;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(AdminLoginRequest $request)
    {
        $admin = Admin::where('email', $request->email)->first();

        if (! $admin || ! Hash::check($request->password, $admin->password)) {
            return response()->json(['success' => false, 'message' => 'Invalid credentials'], 422);
        }

        $token = $admin->createToken('admin-api', ['admin:*'])->plainTextToken;

       return ApiResponse::success(
            'Login successful',
            ['token' => $token, 'admin' => $admin]
        );
    }

    public function me(Request $request)
    {
                return ApiResponse::success(null, $request->user());
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return ApiResponse::success('Logged out');    }

    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();
        return ApiResponse::success('Logged out from all devices');    }
}
