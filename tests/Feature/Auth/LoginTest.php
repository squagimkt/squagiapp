<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_pode_fazer_login_com_credenciais_validas()
    {
        $user = User::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '11999990000',
            'password' => bcrypt('password123'),
            'status' => true,
            'role' => 'user'
        ]);

        $response = $this->post('/login', [
            'email' => 'john@example.com',
            'password' => 'password123'
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    public function test_usuario_nao_pode_fazer_login_com_senha_invalida()
    {
        $user = User::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '11999990000',
            'password' => bcrypt('password123'),
            'status' => true,
            'role' => 'user'
        ]);

        $response = $this->postJson('/login', [
            'email' => 'john@example.com',
            'password' => 'senha_errada'
        ]);

        $this->assertGuest();
        $response->assertStatus(401)
            ->assertJson(['message' => 'Senha ou email invalido']);
    }

    public function test_usuario_suspenso_nao_pode_fazer_login()
    {
        $user = User::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '11999990000',
            'password' => bcrypt('password123'),
            'status' => false,
            'role' => 'user'
        ]);

        $response = $this->postJson('/login', [
            'email' => 'john@example.com',
            'password' => 'password123'
        ]);

        $this->assertGuest();
        $response->assertStatus(403)
            ->assertJson(['message' => 'Conta suspensa, entre em contato com suporte.']);
    }

    public function test_usuario_nao_pode_fazer_login_com_email_inexistente()
    {
        $response = $this->postJson('/login', [
            'email' => 'naoexiste@example.com',
            'password' => 'qualquer123'
        ]);

        $this->assertGuest();
        $response->assertStatus(401)
            ->assertJson(['message' => 'Senha ou email invalido']);
    }
}