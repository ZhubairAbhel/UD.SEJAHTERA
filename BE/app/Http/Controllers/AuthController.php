<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|unique:users',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
        ]);

        $karyawanRoleId = Role::query()
            ->whereRaw('LOWER(name_role) = ?', ['karyawan'])
            ->value('id');

        if (! $karyawanRoleId) {
            return response()->json([
                'message' => 'Role karyawan belum tersedia. Hubungi admin untuk menyiapkan data role.',
            ], 500);
        }

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'id_role' => $karyawanRoleId,
        ]);

        $token = $user->createToken('api-token')->plainTextToken;
        $user = User::with(['role'])->find($user->id);

        return response()->json(['token' => $token, 'user' => $user]);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::with(['role'])
            ->where('username', $validated['username'])
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json(['token' => $token, 'user' => $user]);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Logged out']);
    }
}
