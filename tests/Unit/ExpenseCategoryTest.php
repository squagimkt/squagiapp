<?php

use App\Models\ExpenseCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates root and child categories with relationships', function () {
    $root = ExpenseCategory::factory()->create(['name' => 'Root']);
    $child = ExpenseCategory::factory()->create([
        'name' => 'Child',
        'category_id' => $root->id,
    ]);

    expect($child->parent)->not->toBeNull()
        ->and($child->parent->id)->toBe($root->id)
        ->and($root->children)->toHaveCount(1)
        ->and($root->children->first()->id)->toBe($child->id);
});

it('scopeRoots returns only categories without parent', function () {
    $root1 = ExpenseCategory::factory()->create();
    $root2 = ExpenseCategory::factory()->create();
    $child = ExpenseCategory::factory()->create(['category_id' => $root1->id]);

    $roots = ExpenseCategory::query()->roots()->pluck('id')->all();
    expect($roots)->toContain($root1->id, $root2->id)
        ->and($roots)->not->toContain($child->id);
});
