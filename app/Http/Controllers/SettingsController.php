<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    /**
     * Show the settings profile page.
     */
    public function edit(Request $request)
    {
        return Inertia::render('settings/profile');
    }

    /**
     * Update user profile.
     */
    public function update(Request $request)
    {
        try {
            $user = $request->user();
            
            $data = $request->validate([
                'first_name' => ['required', 'string', 'max:50'],
                'last_name' => ['required', 'string', 'max:50'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
                'phone' => ['required', 'string', 'max:20', 'unique:users,phone,' . $user->id],
            ]);

            // Remove qualquer caracter não numérico do telefone
            $data['phone'] = preg_replace('/\D/', '', $data['phone']);

            // Validação adicional do telefone
            if (strlen($data['phone']) < 10 || strlen($data['phone']) > 11) {
                return response()->json([
                    'errors' => [
                        'phone' => ['O telefone deve ter entre 10 e 11 dígitos.']
                    ]
                ], 422);
            }

            // Valida se tem apenas uma palavra no primeiro nome e sobrenome
            if (str_contains($data['first_name'], ' ')) {
                return response()->json([
                    'errors' => [
                        'first_name' => ['O primeiro nome deve conter apenas uma palavra.']
                    ]
                ], 422);
            }

            if (str_contains($data['last_name'], ' ')) {
                return response()->json([
                    'errors' => [
                        'last_name' => ['O sobrenome deve conter apenas uma palavra.']
                    ]
                ], 422);
            }

            // Capitaliza o primeiro nome e sobrenome
            $data['first_name'] = ucfirst(strtolower($data['first_name']));
            $data['last_name'] = ucfirst(strtolower($data['last_name']));

            // Converte email para minúsculo
            $data['email'] = strtolower($data['email']);

            $user->fill($data);
            $user->save();

            return response()->json(['message' => 'Perfil atualizado com sucesso.']);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }

        return response()->json(['message' => 'Perfil atualizado com sucesso.']);
    }

    /**
     * Show password page
     */
    public function password(Request $request)
    {
        return Inertia::render('settings/password', [
            'title' => 'Senha',
        ]);
    }

    /**
     * Update user password
     */
    public function updatePassword(Request $request)
    {
        try {
            $request->validate([
                'current_password' => ['required', 'string'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ], [
                'current_password.required' => 'A senha atual é obrigatória.',
                'password.required' => 'A nova senha é obrigatória.',
                'password.min' => 'A nova senha deve ter no mínimo 8 caracteres.',
                'password.confirmed' => 'As senhas não conferem.',
            ]);

            $user = $request->user();

            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'errors' => [
                        'current_password' => ['A senha atual está incorreta.']
                    ]
                ], 422);
            }

            $user->password = Hash::make($request->password);
            $user->save();

            return response()->json(['message' => 'Senha atualizada com sucesso.']);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'errors' => $e->errors()
            ], 422);
        }
    }
}
