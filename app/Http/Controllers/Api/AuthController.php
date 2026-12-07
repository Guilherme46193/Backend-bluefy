<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = DB::transaction(fn () => User::create($request->validated()));
        try {
            Mail::to($user->email)->send(new WelcomeMail($user));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return response()->json(['message' => 'Conta criada com sucesso.', 'user' => new UserResource($user), 'token' => $user->createToken('bluefy-web')->plainTextToken], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'E-mail ou senha inválidos.'], 401);
        }

        return response()->json(['message' => 'Login realizado com sucesso.', 'user' => new UserResource($user), 'token' => $user->createToken('bluefy-web')->plainTextToken]);
    }

    public function logout(): JsonResponse
    {
        $token = request()->bearerToken();
        if ($token) {
            request()->user()->tokens()->where('token', hash('sha256', $token))->delete();
        }

        return response()->json(['message' => 'Sessão encerrada.']);
    }

    public function user(): UserResource
    {
        return new UserResource(request()->user());
    }
}
