<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Role;

class AuthController extends Controller
{
    /**
     * Register: buat akun baru dengan role yang dipilih dari dropdown signup.
     * Hanya role yang is_signup_visible = true yang boleh dipakai.
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|min:2|max:255',
            'email'    => 'required|string|email|max:255|unique:users,email',
            'phone'    => 'nullable|string|max:30',
            'password' => 'required|string|min:6',
            'role_id'  => 'required|uuid|exists:roles,id',
        ]);

        // Pastikan role boleh dipilih di halaman signup
        $role = Role::where('id', $data['role_id'])
            ->where('is_signup_visible', true)
            ->first();

        if (!$role) {
            return response()->json([
                'message' => 'Role ini tidak tersedia untuk pendaftaran.'
            ], 422);
        }

        $user = User::create([
            'id'       => Str::uuid(), // jika users.id bertipe uuid
            'name'     => $data['name'],
            'email'    => $data['email'],
            'phone'    => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role_id'  => $data['role_id'],
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role?->name,
            ],
        ]);
    }

    /**
     * Login: verifikasi kredensial, kembalikan token + profil ringkas.
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role?->name,
            ],
        ]);
    }

    /**
     * Me: informasi user saat ini (butuh auth:sanctum).
     */
   public function me(Request $request)
{
    $user = $request->user()->load([
        'role:id,name',
        'role.permissions:id,code,name'
    ]);

    return response()->json([
        'id'          => $user->id,
        'name'        => $user->name,
        'email'       => $user->email,
        'phone'       => $user->phone,
        'role'        => $user->role?->name,
        'permissions' => $user->role?->permissions->pluck('code')
    ]);
}


    /**
     * Logout: revoke semua token user saat ini.
     */
    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();
        return response()->json(['message' => 'Logged out']);
    }
}
