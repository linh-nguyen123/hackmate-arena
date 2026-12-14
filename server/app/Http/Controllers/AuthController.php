<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Đăng ký tài khoản mới và cấp Sanctum Bearer token.
     */
    public function register(Request $request): JsonResponse
    {
        $mergeData = [];
        if (is_string($request->input('email'))) {
            $mergeData['email'] = strtolower(trim($request->input('email')));
        }
        if (is_string($request->input('name'))) {
            $mergeData['name'] = trim($request->input('name'));
        }
        if ($mergeData !== []) {
            $request->merge($mergeData);
        }

        $passwordRules = ['required', 'string', 'min:6'];
        if ($request->exists('password_confirmation')) {
            $passwordRules[] = 'confirmed';
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => $passwordRules,
        ]);

        $user = new User;
        $user->name = trim($validated['name']);
        $user->email = $validated['email'];
        $user->password = Hash::make($validated['password']);
        $user->save();

        $token = $user->createToken('hackmate-api')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    /**
     * Đăng nhập bằng email/mật khẩu và trả về user + Sanctum Bearer token.
     */
    public function login(Request $request): JsonResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge([
                'email' => strtolower(trim($request->input('email'))),
            ]);
        }

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email hoặc mật khẩu không chính xác.',
                'errors' => [
                    'email' => ['Email hoặc mật khẩu không chính xác.'],
                ],
            ], 422);
        }

        $token = $user->createToken('hackmate-api')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ], 200);
    }

    /**
     * Thu hồi Sanctum token hiện tại của người dùng.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Đăng xuất thành công.',
        ], 200);
    }

    /**
     * Trả về thông tin user đang đăng nhập.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
        ], 200);
    }
}
