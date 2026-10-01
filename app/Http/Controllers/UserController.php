<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Token;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Exception;

class UserController extends Controller
{
    /**
     * 1. Obtener los 10 primeros usuarios
     */
    public function getFirstTenUsers()
    {
        try {
            $users = User::limit(10)->get();

            return response()->json([
                'success' => true,
                'message' => 'Usuarios obtenidos correctamente.',
                'data' => $users
            ], 200);
            
        } catch (Exception $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => null
            ], 500);
        }
    }

    /**
     * 2. Crear un nuevo usuario (Contraseña hasheada)
     */
    public function createUser(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                'password' => ['required', 'string', 'min:8'],
            ]);

            // Se encripta la contraseña antes de guardar
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Usuario creado exitosamente.',
                'data' => $user
            ], 201);
            
        } catch (Exception $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => null
            ], 500);
        }
    }

    /**
     * 3. Login de usuario
     */
    public function login(Request $request)
    {
        try {
            $data = $request->validate([
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'string', 'min:8']
            ]);

            // Corrección: Llamar de forma estática al modelo y usar la sintaxis de array para $data
            $user = User::where('email', $data['email'])->first();

            // Verificar si el usuario existe y si la contraseña es correcta usando Hash::check
            if (!$user || !Hash::check($data['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Credenciales inválidas.',
                    'data' => null
                ], 401);
            }

            $oldToken = Token::where('user_id', $user->id)->first();
            if ($oldToken) {
                $oldToken->delete();
            }

            $tokenString = hash('sha256', Str::random(64));
            
            Token::create([
                'user_id' => $user->id,
                'token' => $tokenString
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Login exitoso.',
                'data' => $tokenString
            ], 200);
            
        } catch (Exception $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => null
            ], 500);
        }
    }

    /**
     * 4. Actualizar el nombre del usuario usando su token
     */
    public function updateName(Request $request)
    {
        try {
            $data = $request->validate([
                'token' => ['required', 'string'],
                'name' => ['required', 'string', 'max:255']
            ]);

            // Buscar el token en la base de datos
            $tokenRecord = Token::where('token', $data['token'])->first();

            if (!$tokenRecord) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token no válido o no encontrado.',
                    'data' => null
                ], 401);
            }

            // Buscar el usuario asociado a ese token
            $user = User::find($tokenRecord->user_id);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario asociado al token no encontrado.',
                    'data' => null
                ], 404);
            }

            // Actualizar nombre
            $user->name = $data['name'];
            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Nombre de usuario actualizado exitosamente.',
                'data' => $user
            ], 200);
            
        } catch (Exception $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => null
            ], 500);
        }
    }
}
