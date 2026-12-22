<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // Maior valor aceito pela coluna id (integer no PostgreSQL)
    private const MAX_ID = 2147483647;

    // Um id inválido ("abc", 99999999999) geraria erro de SQL no PostgreSQL,
    // então é tratado como usuário inexistente.
    private function findUser($id)
    {
        if (!ctype_digit((string) $id) || (int) $id > self::MAX_ID)
            return null;

        return User::find($id);
    }

    // ===============================================
    // CREATE - POST /users
    // ===============================================
    public function create(Request $request)
    {
        $this->validate($request, [
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'user'     => 'required|string|max:255|unique:users',
            'password' => 'required|string'
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'user'     => $request->user, // campo de login
            'password' => password_hash($request->password, PASSWORD_DEFAULT)
        ]);

        return response()->json($user, 201);
    }

    // ===============================================
    // READ ALL - GET /users
    // ===============================================
    public function index()
    {
        return response()->json(User::all());
    }

    // ===============================================
    // READ ONE - GET /users/{id}
    // ===============================================
    public function show($id)
    {
        $user = $this->findUser($id);

        if (!$user)
            return response()->json(['error' => 'Not found'], 404);

        return response()->json($user);
    }

    // ===============================================
    // UPDATE - PUT /users/{id}
    // ===============================================
    public function update(Request $request, $id)
    {
        $user = $this->findUser($id);

        if (!$user)
            return response()->json(['error' => 'Not found'], 404);

        // Validação para email e user únicos, ignorando o próprio ID
        $this->validate($request, [
            'name'     => 'sometimes|required|string|max:255',
            'email'    => 'sometimes|required|string|email|max:255|unique:users,email,' . $user->id,
            'user'     => 'sometimes|required|string|max:255|unique:users,user,' . $user->id,
            'password' => 'nullable|string'
        ]);

        // atualiza os campos permitidos
        $user->update($request->only(['name', 'email', 'user']));

        // se enviar nova senha, atualiza
        if ($request->password) {
            $user->password = password_hash($request->password, PASSWORD_DEFAULT);
            $user->save();
        }

        return response()->json($user);
    }

    // ===============================================
    // DELETE - DELETE /users/{id}
    // ===============================================
    public function delete($id)
    {
        $user = $this->findUser($id);

        if (!$user)
            return response()->json(['error' => 'Not found'], 404);

        $user->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
