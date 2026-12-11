<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\M_ActivityLog;
use App\Models\M_Role;
use App\Models\M_User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class C_ApiAuth extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = M_User::with('role')->where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'message' => 'Akun Anda tidak aktif. Hubungi Superadmin.',
            ], 403);
        }

        if (! in_array($user->role?->role_type, [M_Role::TYPE_ADMIN, M_Role::TYPE_VENDOR], true)) {
            return response()->json([
                'message' => 'Akun ini tidak memiliki akses ke aplikasi mobile.',
            ], 403);
        }

        $deviceName = $credentials['device_name'] ?? 'vlp-mobile';
        $token = $user->createToken($deviceName)->plainTextToken;

        M_ActivityLog::record('api_login', "Login mobile ({$deviceName})", $user->id);

        return response()->json([
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var M_User $user */
        $user = $request->user()->load('role');

        return response()->json([
            'user' => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->currentAccessToken()?->delete();

        if ($user) {
            M_ActivityLog::record('api_logout', 'Logout mobile', $user->id);
        }

        return response()->json([
            'message' => 'Berhasil logout.',
        ]);
    }

    private function formatUser(M_User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->slug,
            'role_name' => $user->role?->name,
            'role_type' => $user->role?->role_type,
        ];
    }
}
