<?php

use App\Models\ExpenseCategory;
use App\Models\User;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function adminUser(): User {
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'status' => true,
    ]);
}

it('lists categories via JSON with optional search', function () {
    $user = adminUser();

    ExpenseCategory::factory()->create(['name' => 'Alpha Cat']);
    ExpenseCategory::factory()->create(['name' => 'Beta Group']);

    $resp = test()->actingAs($user)->get(route('admin.expenses.categories.json'));
    $resp->assertOk()->assertJsonCount(2);

    $resp = test()->actingAs($user)->get(route('admin.expenses.categories.json', ['q' => 'Alpha']));
    $resp->assertOk();
    $data = $resp->json();
    expect(collect($data)->pluck('name')->all())->toContain('Alpha Cat')
        ->and(collect($data)->pluck('name')->all())->not->toContain('Beta Group');
});

it('creates a category via store and returns JSON when requested', function () {
    $user = adminUser();

    $payload = [
        'name' => 'New Cat',
        'description' => 'Desc',
        'category_id' => null,
    ];

    $resp = test()->actingAs($user)->postJson(route('admin.expenses.categories.store'), $payload);
    $resp->assertCreated()->assertJsonPath('category.name', 'New Cat');
    $this->assertDatabaseHas('expense_categories', ['name' => 'New Cat']);
});

it('blocks delete when category has linked expenses', function () {
    $user = adminUser();
    $company = Company::factory()->create();
    $owner = User::factory()->create();

    $cat = ExpenseCategory::factory()->create();

    // Insert minimal expense row (respecting FKs)
    DB::table('expenses')->insert([
        'name' => 'Despesa',
        'type' => 'variável',
        'status' => 'pendente',
        'created_at' => now(),
        'updated_at' => now(),
        'payment_limit_date' => null,
        'category_id' => $cat->id,
        'value' => 100,
        'infinite_recurrence' => false,
        'recurrence_period' => null,
        'billable' => false,
        'user_id' => $owner->id,
        'company_id' => $company->id,
        'code' => null,
        'file' => null,
    ]);

    $resp = test()->actingAs($user)->deleteJson(route('admin.expenses.categories.destroy', $cat));
    $resp->assertStatus(409)->assertJson(['message' => true]);
});

it('blocks delete when category has children', function () {
    $user = adminUser();
    $root = ExpenseCategory::factory()->create();
    $child = ExpenseCategory::factory()->create(['category_id' => $root->id]);

    $resp = test()->actingAs($user)->deleteJson(route('admin.expenses.categories.destroy', $root));
    $resp->assertStatus(409);
});

it('deletes a category without children or expenses', function () {
    $user = adminUser();
    $cat = ExpenseCategory::factory()->create();

    $resp = test()->actingAs($user)->deleteJson(route('admin.expenses.categories.destroy', $cat));
    $resp->assertOk()->assertJson(['ok' => true]);
    $this->assertDatabaseMissing('expense_categories', ['id' => $cat->id]);
});
