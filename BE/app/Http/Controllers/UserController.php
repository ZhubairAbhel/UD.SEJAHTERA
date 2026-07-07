<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function me(Request $request)
    {
        $user = auth()->user();

        return response()->json($request->user()->load('role'));
    }

    public function index(Request $request)
    {
        $user = $request->user();

        // Tentukan role yang boleh diakses berdasarkan role user saat ini
        if ($user->id_role === 1) {
            // Role 1 melihat user dengan role 2
            $targetRole = 2;

            $users = User::with('role')
                ->where('id_role', $targetRole)
                ->get();

            return response()->json($users);

        } elseif ($user->id_role === 2) {
            // Role 2 melihat user dengan role 3
            $targetRole = 3;

            $users = User::with('role')
                ->where('id_role', $targetRole)
                ->get();

            return response()->json($users);

        } else {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
    }

    public function createOwner(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role_name' => 'nullable|string|in:owner,owner master',
        ]);

        $roleName = strtolower(trim((string) ($validated['role_name'] ?? 'owner')));
        $roleLookupAliases = match ($roleName) {
            'owner master' => ['owner master', 'owner'],
            default => ['owner'],
        };

        $role = null;
        foreach ($roleLookupAliases as $alias) {
            $candidate = Role::query()
                ->whereRaw('LOWER(name_role) = ?', [$alias])
                ->first();

            if ($candidate) {
                $role = $candidate;
                break;
            }
        }

        if (! $role) {
            return response()->json(['message' => 'Role tidak ditemukan. Jalankan seeder role terlebih dahulu.'], 422);
        }

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'id_role' => $role->id,
        ])->load('role');

        return response()->json([
            'message' => 'Akun owner berhasil dibuat',
            'data' => $user,
        ], 201);
    }
}
