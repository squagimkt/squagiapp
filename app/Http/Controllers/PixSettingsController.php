<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\User;

class PixSettingsController extends Controller
{
    public function edit(Request $request)
    {
        // Verifica se o usuário tem permissão
        if (!in_array($request->user()->role, array_merge(['admin'], User::COLLABORATOR_ROLES))) {
            abort(403, 'Unauthorized');
        }

        $user = $request->user();
        return Inertia::render('settings/pix', [
            'title' => 'PIX',
            'userPix' => [
                'pix' => $user->pix,
                'pixType' => $user->pix_type
            ]
        ]);
    }

    public function update(Request $request)
    {
        // Verifica se o usuário tem permissão
        if (!in_array($request->user()->role, array_merge(['admin'], User::COLLABORATOR_ROLES))) {
            return response()->json(['message' => 'Não autorizado'], 403);
        }

        $request->validate([
            'pix' => ['required', 'string', 'max:255'],
            'pix_type' => ['required', 'string', 'in:CPF,CNPJ,EMAIL,PHONE,RANDOM'],
        ], [
            'pix.required' => 'A chave PIX é obrigatória.',
            'pix.max' => 'A chave PIX não pode ter mais de 255 caracteres.',
            'pix_type.required' => 'O tipo de chave PIX é obrigatório.',
            'pix_type.in' => 'Tipo de chave PIX inválido.'
        ]);

        $pix = $request->pix;
        $pixType = $request->pix_type;

        // Remove formatação conforme o tipo
        switch ($pixType) {
            case 'CPF':
            case 'CNPJ':
            case 'PHONE':
                $pix = preg_replace('/\D/', '', $pix);
                break;
        }

        // Validações específicas por tipo
        switch ($pixType) {
            case 'CPF':
                if (strlen($pix) !== 11) {
                    return response()->json(['message' => 'CPF inválido'], 422);
                }
                break;
            case 'CNPJ':
                if (strlen($pix) !== 14) {
                    return response()->json(['message' => 'CNPJ inválido'], 422);
                }
                break;
            case 'EMAIL':
                if (!filter_var($pix, FILTER_VALIDATE_EMAIL)) {
                    return response()->json(['message' => 'E-mail inválido'], 422);
                }
                break;
            case 'PHONE':
                if (strlen($pix) < 11 || strlen($pix) > 13) {
                    return response()->json(['message' => 'Telefone inválido'], 422);
                }
                break;
            case 'RANDOM':
                if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $pix)) {
                    return response()->json(['message' => 'Chave aleatória inválida'], 422);
                }
                break;
        }

        $user = $request->user();
        $user->pix = $pix;
        $user->pix_type = $pixType;
        $user->save();

        return response()->json(['message' => 'Chave PIX atualizada com sucesso.']);
    }
}