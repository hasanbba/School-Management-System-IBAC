<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $r = $request->validate(['email' => 'required|email', 'password' => 'required']);
        $u = User::where('email', $r['email'])->first();
        if (! $u || ! Hash::check($r['password'], $u->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }
        $token = $u->createToken('api')->plainTextToken;

        return response()->json(['user' => $u, 'token' => $token, 'roles' => $u->getRoleNames(), 'permissions' => $u->getAllPermissions()->pluck('name')]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json(['user' => $user, 'roles' => $user->getRoleNames(), 'permissions' => $user->getAllPermissions()->pluck('name')]);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json(['ok' => true]);
    }
}
