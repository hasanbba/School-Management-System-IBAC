<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $r = $request->validate(['email' => 'required|email', 'password' => 'required']);
        $u = User::where('email', $r['email'])->first();
        if (! $u || ! Hash::check($r['password'], $u->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }
        if ($u->isLoginDisabled()) {
            return response()->json(['message' => 'This account has been disabled. Please contact the school office.'], 403);
        }
        $token = $u->createToken('api')->plainTextToken;

        return response()->json(['user' => $u, 'token' => $token, 'roles' => $u->getRoleNames(), 'permissions' => $u->getAllPermissions()->pluck('name')]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json(['user' => $user, 'roles' => $user->getRoleNames(), 'permissions' => $user->getAllPermissions()->pluck('name')]);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:12', 'max:255', 'confirmed', 'different:current_password'],
        ]);
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is incorrect.']);
        }

        $user->forceFill(['password' => Hash::make($data['password'])])->save();
        $user->tokens()->where('id', '!=', $user->currentAccessToken()?->id)->delete();

        return response()->json(['ok' => true]);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json(['ok' => true]);
    }
}
