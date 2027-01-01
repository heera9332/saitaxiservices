<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PasswordChanged;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    public function forgot(Request $request): JsonResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:255']]);

        Password::sendResetLink($credentials);

        return response()->json(['message' => 'If an account exists for this email, you will receive a password reset link shortly.']);
    }

    public function reset(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        $account = null;
        $status = Password::reset($credentials, function (User $user, string $password) use (&$account): void {
            DB::transaction(function () use ($user, $password): void {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();
                $user->tokens()->delete();
            });
            $account = $user;
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['token' => 'This link is invalid or expired. Request a new password reset link.']);
        }

        event(new PasswordReset($account));
        rescue(fn () => $account->notify(new PasswordChanged));

        return response()->json(['message' => 'Your password has been reset.']);
    }
}
