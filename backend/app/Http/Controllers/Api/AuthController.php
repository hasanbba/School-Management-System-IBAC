<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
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

    /**
     * Always answers the same way so the form cannot be used to find out which emails have accounts.
     */
    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $user = User::where('email', $data['email'])->first();
        if ($user && ! $user->isLoginDisabled()) {
            try {
                Password::sendResetLink(['email' => $user->email]);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return response()->json(['message' => 'If an account exists for this email, a password reset link has been sent.']);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'max:255', 'confirmed'],
        ]);
        $user = User::where('email', $data['email'])->first();
        if ($user && $user->isLoginDisabled()) {
            throw ValidationException::withMessages(['email' => 'This account has been disabled. Please contact the school office.']);
        }

        $status = Password::reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => Hash::make($password)])->save();
            $user->tokens()->delete();
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This password reset link is invalid or has expired. Please request a new one.']);
        }

        return response()->json(['ok' => true]);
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
