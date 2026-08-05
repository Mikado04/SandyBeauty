<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;


class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create($data);

        return response()->json([
            'token' => $user->createToken('api')->plainTextToken,
            'user'  => UserResource::make($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        return response()->json([
            'token' => $user->createToken('api')->plainTextToken,
            'user'  => UserResource::make($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }

    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }

    public function forgotPassword(Request $request): JsonResponse
{
    $request->validate(['email' => ['required', 'email']]);

    PasswordBroker::sendResetLink($request->only('email'));

    return response()->json([
        'message' => "Si cette adresse est enregistrée, un lien de réinitialisation vient d'être envoyé.",
    ]);
}

public function resetPassword(Request $request): JsonResponse
{
    $request->validate([
        'token'    => ['required', 'string'],
        'email'    => ['required', 'email'],
        'password' => ['required', 'confirmed', Password::defaults()],
    ]);

    $status = PasswordBroker::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function (User $user, string $password) {
            $user->forceFill([
                'password'       => $password,
                'remember_token' => Str::random(60),
            ])->save();

            $user->tokens()->delete();

            event(new PasswordReset($user));
        }
    );

    if ($status !== PasswordBroker::PasswordReset) {
        throw ValidationException::withMessages(['email' => [__($status)]]);
    }

    return response()->json(['message' => 'Mot de passe réinitialisé.']);
}

}
