<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GoogleIdToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required|confirmed|min:6',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        return response()->json(['message' => 'Usuario registrado correctamente'], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        // Sin contraseña la cuenta es solo de Google: Hash::check no acepta null.
        if (! $user || ! $user->password || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales no son válidas.'],
            ]);
        }

        $this->verificarQuePuedeEntrar($user);

        return $this->sesion($user);
    }

    public function google(Request $request, GoogleIdToken $google)
    {
        $request->validate(['credential' => 'required|string']);

        if (! $google->configurado()) {
            return response()->json([
                'message' => 'El ingreso con Google no está configurado en este entorno.',
            ], 503);
        }

        try {
            $datos = $google->verificar($request->credential);
        } catch (Throwable $e) {
            Log::warning('Google: token rechazado. '.$e->getMessage());

            throw ValidationException::withMessages([
                'credential' => ['No pudimos validar tu cuenta de Google. Volvé a intentar.'],
            ]);
        }

        $user = $this->buscarOCrear($datos);

        $this->verificarQuePuedeEntrar($user);

        return $this->sesion($user);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Sesión cerrada']);
    }

    private function buscarOCrear(array $datos): User
    {
        $user = User::where('google_id', $datos['sub'])->first();

        if ($user) {
            return $user;
        }

        $existente = User::where('email', $datos['email'])->first();

        if ($existente) {
            // Sin email verificado, vincular sería regalar la cuenta a cualquiera
            // que registre ese mismo email en otro proveedor.
            if (! $datos['email_verificado']) {
                throw ValidationException::withMessages([
                    'credential' => ['Ya existe una cuenta con ese email. Ingresá con tu contraseña.'],
                ]);
            }

            $existente->forceFill(['google_id' => $datos['sub']])->save();

            return $existente;
        }

        return User::create([
            'name' => $datos['nombre'],
            'email' => $datos['email'],
            'google_id' => $datos['sub'],
            'password' => null,
            'rol' => User::ROL_CLIENTE,
        ]);
    }

    private function verificarQuePuedeEntrar(User $user): void
    {
        if ($user->estaBloqueado()) {
            throw ValidationException::withMessages([
                'email' => ['Tu cuenta está bloqueada. Contactate con la tienda.'],
            ]);
        }
    }

    private function sesion(User $user)
    {
        return response()->json([
            'user' => $user,
            'token' => $user->createToken('token')->plainTextToken,
        ]);
    }
}
