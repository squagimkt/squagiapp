<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;
    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->admin = User::factory()->admin()->create();
        $this->regularUser = User::factory()->user()->create();
        $this->company = Company::factory()->create();
    }

    // ======================== INDEX TESTS ========================

    public function test_admin_can_view_users_index()
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/users');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('admin/users/index'));
    }

    public function test_regular_user_cannot_view_users_index()
    {
        $response = $this->actingAs($this->regularUser)
            ->get('/admin/users');

        $response->assertStatus(403);
    }

    public function test_unauthorized_user_cannot_access_users_index()
    {
        $response = $this->get('/admin/users');
        
        $response->assertRedirect('/login');
    }

    public function test_users_index_returns_pagination()
    {
        User::factory(30)->user()->create();

        $response = $this->actingAs($this->admin)
            ->get('/admin/users');

        $response->assertInertia(fn ($page) => 
            $page->has('users.meta')
                ->where('users.meta.total', 31) // admin criado + 30 do factory
        );
    }

    public function test_users_can_be_searched_by_name()
    {
        $user = User::factory()->user()->create(['first_name' => 'João', 'last_name' => 'Silva']);

        $response = $this->actingAs($this->admin)
            ->get('/admin/users?q=João');

        $response->assertInertia(fn ($page) => 
            $page->where('q', 'João')
        );
    }

    public function test_users_can_be_searched_by_email()
    {
        $user = User::factory()->user()->create(['email' => 'teste@example.com']);

        $response = $this->actingAs($this->admin)
            ->get('/admin/users?q=teste@example.com');

        $response->assertInertia(fn ($page) => 
            $page->where('q', 'teste@example.com')
        );
    }

    public function test_users_can_be_searched_by_id()
    {
        $user = User::factory()->user()->create();

        $response = $this->actingAs($this->admin)
            ->get('/admin/users?q=' . $user->id);

        $response->assertInertia(fn ($page) => 
            $page->where('q', (string)$user->id)
        );
    }

    // ======================== CREATE TESTS ========================

    public function test_admin_can_view_create_user_page()
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/users/create');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('admin/users/create'));
    }

    public function test_regular_user_cannot_view_create_user_page()
    {
        $response = $this->actingAs($this->regularUser)
            ->get('/admin/users/create');

        $response->assertStatus(403);
    }

    // ======================== STORE TESTS ========================

    public function test_admin_can_create_user()
    {
        $userData = [
            'first_name' => 'João',
            'last_name' => 'Silva',
            'email' => 'joao@example.com',
            'phone' => '31987654321',
            'password' => 'senha123456',
            'notify_push' => true,
            'notify_sms' => false,
            'notify_whatsapp' => true,
            'notify_email' => false,
        ];

        $response = $this->actingAs($this->admin)
            ->postJson('/admin/users', $userData);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'success',
            'message',
            'user' => ['id', 'first_name', 'last_name', 'email', 'phone'],
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'joao@example.com',
            'phone' => '31987654321',
        ]);
    }

    public function test_cannot_create_user_without_required_fields()
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/admin/users', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['first_name', 'email', 'password']);
    }

    public function test_cannot_create_user_with_duplicate_email()
    {
        $existingUser = User::factory()->user()->create(['email' => 'duplicate@example.com']);

        $response = $this->actingAs($this->admin)
            ->postJson('/admin/users', [
                'first_name' => 'Novo',
                'last_name' => 'Usuário',
                'email' => 'duplicate@example.com',
                'phone' => '31987654321',
                'password' => 'senha123456',
                'notify_whatsapp' => true,
            ]);

        $response->assertStatus(422);
    }

    public function test_cannot_create_user_with_duplicate_phone()
    {
        $existingUser = User::factory()->user()->create(['phone' => '31987654321']);

        $response = $this->actingAs($this->admin)
            ->postJson('/admin/users', [
                'first_name' => 'Novo',
                'last_name' => 'Usuário',
                'email' => 'novo@example.com',
                'phone' => '31987654321',
                'password' => 'senha123456',
                'notify_whatsapp' => true,
            ]);

        $response->assertStatus(422);
    }

    public function test_cannot_create_user_without_notification_preference()
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/admin/users', [
                'first_name' => 'João',
                'last_name' => 'Silva',
                'email' => 'joao@example.com',
                'phone' => '31987654321',
                'password' => 'senha123456',
                'notify_push' => false,
                'notify_sms' => false,
                'notify_whatsapp' => false,
                'notify_email' => false,
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['notify']);
    }

    public function test_user_password_is_hashed()
    {
        $plainPassword = 'senha123456';
        
        $this->actingAs($this->admin)
            ->postJson('/admin/users', [
                'first_name' => 'João',
                'last_name' => 'Silva',
                'email' => 'joao@example.com',
                'phone' => '31987654321',
                'password' => $plainPassword,
                'notify_whatsapp' => true,
            ]);

        $user = User::where('email', 'joao@example.com')->first();
        $this->assertNotEquals($plainPassword, $user->password);
    }

    public function test_idempotency_key_prevents_duplicate_creation()
    {
        $key = 'test-idempotency-key-123';
        $userData = [
            'first_name' => 'João',
            'last_name' => 'Silva',
            'email' => 'joao@example.com',
            'phone' => '31987654321',
            'password' => 'senha123456',
            'notify_whatsapp' => true,
            'idempotency_key' => $key,
        ];

        $response1 = $this->actingAs($this->admin)
            ->postJson('/admin/users', $userData);

        $userId = $response1->json('user.id');

        // Tentar criar novamente com mesmo idempotency_key
        $response2 = $this->actingAs($this->admin)
            ->postJson('/admin/users', $userData);

        $response2->assertStatus(201);
        $this->assertEquals($userId, $response2->json('user.id'));
        
        // Verificar que apenas um usuário foi criado
        $this->assertEquals(1, User::where('email', 'joao@example.com')->count());
    }

    // ======================== VIEW/EDIT TESTS ========================

    public function test_admin_can_view_user_details()
    {
        $user = User::factory()->user()->create();

        $response = $this->actingAs($this->admin)
            ->get("/admin/users/{$user->id}/view");

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('admin/users/edit'));
    }

    public function test_user_can_view_own_details()
    {
        $response = $this->actingAs($this->regularUser)
            ->get("/admin/users/{$this->regularUser->id}/view");

        $response->assertStatus(200);
    }

    public function test_user_cannot_view_other_user_details()
    {
        $otherUser = User::factory()->user()->create();

        $response = $this->actingAs($this->regularUser)
            ->get("/admin/users/{$otherUser->id}/view");

        $response->assertStatus(403);
    }

    // ======================== UPDATE TESTS ========================

    public function test_admin_can_update_user()
    {
        $user = User::factory()->user()->create();

        $response = $this->actingAs($this->admin)
            ->patchJson("/admin/users/{$user->id}", [
                'first_name' => 'João Atualizado',
                'last_name' => 'Silva Atualizado',
                'phone' => '31999999999',
                'status' => 0,
            ]);

        $response->assertStatus(200);
        
        $user->refresh();
        $this->assertEquals('João Atualizado', $user->first_name);
        $this->assertEquals('31999999999', $user->phone);
    }

    public function test_user_can_update_own_profile()
    {
        $response = $this->actingAs($this->regularUser)
            ->patchJson("/admin/users/{$this->regularUser->id}", [
                'first_name' => 'Novo Nome',
            ]);

        $response->assertStatus(200);
        
        $this->regularUser->refresh();
        $this->assertEquals('Novo Nome', $this->regularUser->first_name);
    }

    public function test_user_cannot_update_other_user()
    {
        $otherUser = User::factory()->user()->create();

        $response = $this->actingAs($this->regularUser)
            ->patchJson("/admin/users/{$otherUser->id}", [
                'first_name' => 'Hackeado',
            ]);

        $response->assertStatus(403);
    }

    // ======================== TOGGLE TESTS ========================

    public function test_admin_can_toggle_user_status()
    {
        $user = User::factory()->user()->create(['status' => 1]);

        $response = $this->actingAs($this->admin)
            ->postJson("/admin/users/{$user->id}/toggle");

        $response->assertStatus(200);
        
        $user->refresh();
        $this->assertEquals(0, $user->status);
    }

    public function test_cannot_toggle_own_status()
    {
        $response = $this->actingAs($this->admin)
            ->postJson("/admin/users/{$this->admin->id}/toggle");

        $response->assertStatus(403);
    }
}
