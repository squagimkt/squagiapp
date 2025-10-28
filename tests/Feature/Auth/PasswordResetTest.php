<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\TestCase;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\PasswordResetService;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_pode_solicitar_link_de_recuperacao()
    {
        Notification::fake();

        $user = User::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '11999990001',
            'password' => bcrypt('password123'),
            'status' => true,
            'role' => 'user'
        ]);

        $response = $this->postJson('/forgot-password', [
            'email' => 'john@example.com'
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Se existir essa conta, enviaremos um link para recuperar a senha.']);

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_usuario_pode_redefinir_senha_com_token_valido()
    {
        $user = User::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '11999990002',
            'password' => bcrypt('password123'),
            'status' => true,
            'role' => 'user'
        ]);

        $resetService = new PasswordResetService();
        $token = $resetService->createOrReuseToken('john@example.com');

        $response = $this->postJson('/reset-password', [
            'token' => $token,
            'email' => 'john@example.com',
            'password' => 'nova_senha123',
            'password_confirmation' => 'nova_senha123'
        ]);

        $response->assertStatus(200);

        // Verifica se consegue fazer login com a nova senha
        $loginResponse = $this->postJson('/login', [
            'email' => 'john@example.com',
            'password' => 'nova_senha123'
        ]);

    // Backend redirects on successful login
    $loginResponse->assertRedirect('/dashboard');
    $this->assertAuthenticated();
    }

    public function test_nao_pode_redefinir_senha_com_token_invalido()
    {
        $user = User::create([
            'first_name' => 'Daniela',
            'last_name' => 'Silva',
            'email' => 'daniela78@example.com',
            'phone' => '11999990003',
            'password' => bcrypt('password123'),
            'status' => true,
            'role' => 'user'
        ]);

        $response = $this->postJson('/reset-password', [
            'token' => 'token_invalido',
            'email' => $user->email,
            'password' => 'nova_senha123',
            'password_confirmation' => 'nova_senha123'
        ]);

        $response->assertStatus(422)
            ->assertJson(['message' => 'Link de redefinição de senha inválido ou expirado.']);
    }

    public function test_email_invalido_nao_envia_link_de_recuperacao()
    {
        Notification::fake();

        $response = $this->postJson('/forgot-password', [
            'email' => 'naoexiste@example.com'
        ]);

        $response->assertStatus(422)
            ->assertJson(['message' => 'E-mail não cadastrado']);

        Notification::assertNothingSent();
    }

    public function test_token_e_removido_apos_redefinicao_bem_sucedida()
    {
        $user = User::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '11999990004',
            'password' => bcrypt('password123'),
            'status' => true,
            'role' => 'user'
        ]);

        $resetService = new PasswordResetService();
        $token = $resetService->createOrReuseToken('john@example.com');

        $this->postJson('/reset-password', [
            'token' => $token,
            'email' => 'john@example.com',
            'password' => 'nova_senha123',
            'password_confirmation' => 'nova_senha123'
        ]);

        // Verifica se o token foi removido
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'john@example.com'
        ]);
    }
}