<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string|max:200']);
        $cfg = config('akimai.login');

        $user = User::where('email', strtolower($data['email']))->first();

        if ($user?->locked_until?->isFuture()) {
            AuditLogger::log('user', $user->id, 'login_locked', [], $user);

            return response()->json(['message' => 'Учётная запись временно заблокирована из-за ошибок входа. Повторите позже.'], 423);
        }

        $valid = $user && $user->status === 'active' && Hash::check($data['password'], $user->password);
        if (! $valid) {
            if (! $user) {
                Hash::make($data['password']);   // выравниваем время ответа, чтобы нельзя было перебирать email
            } else {
                $user->failed_login_count++;
                if ($user->failed_login_count >= $cfg['max_attempts']) {
                    $user->locked_until = now()->addMinutes($cfg['lock_minutes']);
                    $user->failed_login_count = 0;
                }
                $user->save();
                AuditLogger::log('user', $user->id, 'login_failed', [], $user);
            }

            return response()->json(['message' => 'Неверный email или пароль.'], 401);
        }

        $user->forceFill(['failed_login_count' => 0, 'locked_until' => null, 'last_login_at' => now()])->save();
        $token = $user->createToken('web', ['*'], now()->addMinutes(config('akimai.token_ttl_minutes')));
        Cache::put("idle:{$token->accessToken->id}", 1, now()->addMinutes(config('akimai.idle_timeout_minutes')));
        AuditLogger::log('user', $user->id, 'login', [], $user);

        return response()->json(['token' => $token->plainTextToken, 'user' => new UserResource($user)]);
    }

    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        Cache::forget("idle:{$token->id}");
        $token->delete();
        AuditLogger::log('user', $request->user()->id, 'logout');

        return response()->noContent();
    }
}
