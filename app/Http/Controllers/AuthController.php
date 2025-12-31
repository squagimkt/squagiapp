<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LoginAttemptService;
use App\Services\SecurityAlertService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function showLogin()
    {
        return Inertia::render('auth/Login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $email = strtolower($credentials['email']);
        $password = $credentials['password'];
        $remember = $request->has('remember') && $request->input('remember');

        // ===== P1.2: Verificar se conta está bloqueada por tentativas falhas =====
        $lockoutStatus = LoginAttemptService::isAccountLocked($email);
        
        if ($lockoutStatus) {
            LoginAttemptService::recordAttempt($email, false, 'account_locked');
            
            // Enviar alerta ao admin se suspeita de ataque
            SecurityAlertService::alertAdminIfSuspicious($email);
            
            Log::warning('Login attempt on locked account', [
                'email' => $email,
                'ip' => $request->ip(),
                'lockout_type' => $lockoutStatus['type'],
                'unlock_at' => $lockoutStatus['unlock_at'],
            ]);

            $message = $lockoutStatus['type'] === 'hard' 
                ? "Conta bloqueada por 24 horas. Tente novamente em {$lockoutStatus['duration']} horas."
                : "Muitas tentativas de login. Tente novamente em {$lockoutStatus['duration']} minutos.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'locked_until' => $lockoutStatus['unlock_at'],
                ], 429);
            }

            return Redirect::back()
                ->with('error', $message)
                ->withInput();
        }

        // Localizar usuário pelo email
        $user = User::where('email', $email)->first();

        if ($user) {
            if (Hash::check($password, $user->password)) {
                // Senha correta — verificar status da conta
                if (!$user->status) {
                    LoginAttemptService::recordAttempt($email, false, 'account_inactive');
                    
                    Log::info('Login attempt on inactive account', [
                        'user_id' => $user->id,
                        'email' => $email,
                        'ip' => $request->ip(),
                    ]);

                    if ($request->expectsJson()) {
                        return response()->json(['message' => 'Conta suspensa, entre em contato com suporte.'], 403);
                    }

                    return Redirect::back()
                        ->with('error', 'Conta suspensa, entre em contato com suporte.')
                        ->withInput();
                }

                // Login bem-sucedido
                LoginAttemptService::recordAttempt($email, true);
                // Limpar tentativas falhas anteriores
                LoginAttemptService::clearFailedAttempts($email);

                Auth::login($user, $remember);
                $request->session()->regenerate();

                Log::info('User logged in successfully', [
                    'user_id' => $user->id,
                    'email' => $email,
                    'ip' => $request->ip(),
                ]);

                return Redirect::route('dashboard');
            } else {
                // Senha inválida
                LoginAttemptService::recordAttempt($email, false, 'invalid_password');
                
                Log::warning('Failed login attempt - invalid password', [
                    'email' => $email,
                    'ip' => $request->ip(),
                    'attempts_in_15_min' => LoginAttemptService::getFailedAttemptsLast15Minutes($email),
                ]);
            }
        } else {
            // Usuário não encontrado
            LoginAttemptService::recordAttempt($email, false, 'user_not_found');
            
            Log::warning('Failed login attempt - user not found', [
                'email' => $email,
                'ip' => $request->ip(),
            ]);
        }

        // Resposta genérica (não revela se user existe ou não)
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Senha ou email invalido'], 401);
        }

        return Redirect::back()->with('error', 'Senha ou email invalido')->withInput();
    }

    public function showRegister()
    {
        return Inertia::render('auth/Register');
    }

    public function register(Request $request)
    {
        try {
            $data = $request->validate([
                'first_name' => ['required', 'string', 'max:50'],
                'last_name' => ['required', 'string', 'max:50'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
                'password' => ['required', 'confirmed', 'min:8'],
                'password_confirmation' => ['required', 'string', 'min:8'],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $errors = $e->validator->errors()->toArray();
            // Trata erro de confirmação de senha
            if (isset($errors['password']) && (in_array('validation.confirmed', $errors['password']) || in_array(__('validation.confirmed'), $errors['password']))) {
                $errors['password'] = ['As senhas não coincidem.'];
            }
            return response()->json(['errors' => $errors], 422);
        }

        // montar first_name / last_name a partir de name quando fornecido
        if (! empty($data['name']) && (empty($data['first_name']) || empty($data['last_name']))) {
            $parts = preg_split('/\s+/', trim($data['name']), 2);
            $first = $parts[0] ?? '';
            $last = $parts[1] ?? '';
        } else {
            $first = $data['first_name'] ?? '';
            $last = $data['last_name'] ?? '';
        }

        $user = User::create([
            'first_name' => $first,
            'last_name' => $last,
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
        ]);

        Auth::login($user);

        return Redirect::route('dashboard');
    }

    public function showForgot()
    {
        return Inertia::render('auth/ForgotPassword');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $email = strtolower($request->input('email'));

        // ===== P1.2: P2.5 - Verificar limite de tentativas de reset de senha =====
        if (!LoginAttemptService::canResetPassword($email)) {
            LoginAttemptService::recordPasswordResetAttempt($email, false);
            
            Log::warning('Too many password reset attempts', [
                'email' => $email,
                'ip' => $request->ip(),
                'attempts_24h' => LoginAttemptService::getPasswordResetAttemptsLast24Hours($email),
            ]);

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'message' => 'Muitas tentativas. Tente novamente em 24 horas.'
                ], 429);
            }

            return Redirect::back()
                ->withErrors(['email' => 'Muitas tentativas de reset. Tente novamente em 24 horas.']);
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $resetService = new \App\Services\PasswordResetService();
            $token = $resetService->createOrReuseToken($email);

            $user->notify(new \App\Notifications\ResetPasswordNotification($token));

            // Registrar tentativa bem-sucedida
            LoginAttemptService::recordPasswordResetAttempt($email, true);

            Log::info('Password reset requested', [
                'email' => $email,
                'ip' => $request->ip(),
            ]);

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['message' => 'Se existir essa conta, enviaremos um link para recuperar a senha.'], 200);
            }
            return Redirect::back()->with('status', 'Se existir essa conta, enviaremos um link para recuperar a senha.');
        }

        // Resposta genérica (não revela se email existe)
        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json(['message' => 'Se existir essa conta, enviaremos um link para recuperar a senha.'], 200);
        }

        return Redirect::back()->with('status', 'Se existir essa conta, enviaremos um link para recuperar a senha.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return Redirect::route('home');
    }

    /**
     * Processa a redefinição de senha (rota POST /reset-password)
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $email = strtolower($request->input('email'));
        $token = $request->input('token'); // Token já está no formato correto

        $resetService = new \App\Services\PasswordResetService();

        if (!$resetService->validateToken($email, $token)) {
            $message = 'Link de redefinição de senha inválido ou expirado.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['message' => $message], 422);
            }
            return Redirect::back()->withErrors(['email' => $message]);
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            $message = 'Não foi possível encontrar um usuário com este e-mail.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['message' => $message], 422);
            }
            return Redirect::back()->withErrors(['email' => $message]);
        }

        try {
            // Atualizar apenas a senha, sem mexer em outros campos
            $user->forceFill([
                'password' => Hash::make($request->password)
            ])->save();

            // Remover token após uso bem-sucedido
            $resetService->deleteToken($email);

            $message = 'Senha redefinida com sucesso! Você já pode fazer login com sua nova senha.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['message' => $message], 200);
            }
            return Redirect::route('login')->with('status', $message);
        } catch (\Exception $e) {
            \Log::error('Erro ao redefinir senha: ' . $e->getMessage());
            $message = 'Ocorreu um erro ao redefinir sua senha. Por favor, tente novamente.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['message' => $message], 500);
            }
            return Redirect::back()->withErrors(['email' => $message]);
        }
    }

    /**
     * Mapear os códigos de status do Password Broker para mensagens PT-BR amigáveis.
     */
    protected function mapPasswordStatus(string $status): string
    {
        // Alguns brokers retornam chaves de tradução (ex.: 'passwords.throttled')
        // Garantimos mensagens legíveis em português.
        switch ($status) {
            case Password::RESET_LINK_SENT:
            case Password::PASSWORD_RESET:
                return 'Se existir essa conta, enviaremos um link para recuperar a senha.';

                // alguns ambientes retornam a chave 'passwords.throttled'
            case 'passwords.throttled':
                return 'Muitas tentativas. Aguarde alguns minutos antes de tentar novamente.';

                // fallback para outras chaves conhecidas
            default:
                // tentar traduzir via helper, mas se nada for encontrado, devolver mensagem genérica
                $translated = __($status);
                if ($translated === $status) {
                    return 'Ocorreu um erro ao processar sua solicitação. Tente novamente mais tarde.';
                }
                return $translated;
        }
    }
}
