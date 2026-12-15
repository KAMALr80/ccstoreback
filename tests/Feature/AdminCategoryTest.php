<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
});

it('creates a sub-category with a menu icon that the storefront menu shows', function () {
    $parent = Category::create(['name' => 'Beverages', 'is_active' => true]);

    $this->actingAs($this->admin)
        ->post('/admin/categories', ['name' => 'Iced Tea', 'parent_id' => $parent->id, 'icon' => 'fa-solid fa-mug-hot', 'sort_order' => 2, 'is_active' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $menu = $this->getJson('/api/categories')->assertOk()->json('data.0');

    expect($menu['name'])->toBe('Beverages')
        ->and($menu['children'][0]['name'])->toBe('Iced Tea')
        ->and($menu['children'][0]['icon'])->toBe('fa-solid fa-mug-hot');
});

it('updates a category and clears the cached menu', function () {
    $category = Category::create(['name' => 'Snacks', 'is_active' => true]);
    $this->getJson('/api/categories')->assertJsonPath('data.0.name', 'Snacks'); // warms the cache

    $this->actingAs($this->admin)
        ->patch("/admin/categories/{$category->id}", ['name' => 'Candy & Snacks', 'icon' => 'fa-solid fa-candy-cane', 'is_active' => true])
        ->assertSessionHasNoErrors();

    $this->getJson('/api/categories')
        ->assertJsonPath('data.0.name', 'Candy & Snacks')
        ->assertJsonPath('data.0.icon', 'fa-solid fa-candy-cane');
});

it('keeps the category tree two levels deep', function () {
    $top = Category::create(['name' => 'Top', 'is_active' => true]);
    $child = Category::create(['name' => 'Child', 'parent_id' => $top->id, 'is_active' => true]);

    $this->actingAs($this->admin)
        ->post('/admin/categories', ['name' => 'Grandchild', 'parent_id' => $child->id])
        ->assertSessionHasErrors('parent_id');

    $this->actingAs($this->admin)
        ->patch("/admin/categories/{$top->id}", ['name' => 'Top', 'parent_id' => Category::create(['name' => 'Other'])->id])
        ->assertSessionHasErrors('parent_id');

    $this->actingAs($this->admin)
        ->post('/admin/categories', ['name' => 'Bad icon', 'icon' => '"><script>'])
        ->assertSessionHasErrors('icon');
});

it('deletes only empty categories', function () {
    $top = Category::create(['name' => 'Top', 'is_active' => true]);
    $child = Category::create(['name' => 'Child', 'parent_id' => $top->id, 'is_active' => true]);
    Product::create(['name' => 'Thing', 'sku' => 'T-1', 'type' => 'simple', 'category_id' => $top->id, 'sub_category_id' => $child->id, 'regular_price' => 1, 'is_active' => true]);

    $this->actingAs($this->admin)->delete("/admin/categories/{$top->id}")->assertSessionHas('error');
    $this->actingAs($this->admin)->delete("/admin/categories/{$child->id}")->assertSessionHas('error');

    $empty = Category::create(['name' => 'Empty', 'is_active' => true]);
    $this->actingAs($this->admin)->delete("/admin/categories/{$empty->id}")->assertSessionHas('success');

    expect(Category::find($empty->id))->toBeNull()
        ->and(Category::find($top->id))->not->toBeNull();
});

it('is for administrators only', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user)->post('/admin/categories', ['name' => 'Nope'])->assertForbidden();
    expect(Category::where('name', 'Nope')->exists())->toBeFalse();
});
