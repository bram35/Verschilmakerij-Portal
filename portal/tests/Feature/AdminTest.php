<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('users cannot reach the beheer pages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.categories.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.users.store'), [
        'name' => 'Hacker',
        'email' => 'hacker@example.com',
        'password' => 'password',
        'role' => 'beheerder',
    ])->assertForbidden();

    expect(User::count())->toBe(1);
});

test('admins can create an account with email and password', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('beheer/gebruikers')->has('users', 1));

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Jan Jansen',
        'email' => 'jan@example.com',
        'password' => 'geheim1234',
        'role' => 'gebruiker',
    ])->assertRedirect(route('admin.users.index'));

    $user = User::where('email', 'jan@example.com')->sole();
    expect($user->is_admin)->toBeFalse()
        ->and(Hash::check('geheim1234', $user->password))->toBeTrue();

    auth()->logout();

    $this->post(route('login.store'), [
        'email' => 'jan@example.com',
        'password' => 'geheim1234',
    ])->assertRedirect('/');
});

test('admins can change role and password of an account', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)->get(route('admin.users.edit', $user))->assertOk();

    $this->actingAs($admin)->put(route('admin.users.update', $user), [
        'name' => 'Nieuwe Naam',
        'email' => $user->email,
        'password' => 'nieuwwachtwoord',
        'role' => 'beheerder',
    ])->assertRedirect(route('admin.users.index'));

    $user->refresh();
    expect($user->name)->toBe('Nieuwe Naam')
        ->and($user->is_admin)->toBeTrue()
        ->and(Hash::check('nieuwwachtwoord', $user->password))->toBeTrue();
});

test('leaving the password empty keeps the old password', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)->put(route('admin.users.update', $user), [
        'name' => $user->name,
        'email' => $user->email,
        'password' => '',
        'role' => 'gebruiker',
    ])->assertSessionHasNoErrors();

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('admins cannot demote or delete themselves', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.users.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'role' => 'gebruiker',
    ])->assertSessionHasErrors('role');

    $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHasErrors('user');

    expect($admin->fresh()->is_admin)->toBeTrue();
});

test('admins can delete another account', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)->delete(route('admin.users.destroy', $user))->assertRedirect(route('admin.users.index'));

    expect(User::find($user->id))->toBeNull();
});

test('admins can manage categories', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('beheer/categorieen'));

    $this->actingAs($admin)->post(route('admin.categories.store'), [
        'name' => 'Bestuur',
        'admin_only' => true,
    ])->assertRedirect(route('admin.categories.index'));

    $category = Category::where('name', 'Bestuur')->sole();
    expect($category->admin_only)->toBeTrue();

    $this->actingAs($admin)->put(route('admin.categories.update', $category), [
        'name' => 'Bestuurszaken',
        'admin_only' => false,
    ]);

    expect($category->fresh())->name->toBe('Bestuurszaken')->admin_only->toBeFalse();

    $this->actingAs($admin)->delete(route('admin.categories.destroy', $category));

    expect(Category::find($category->id))->toBeNull();
});

test('a category with messages cannot be deleted', function () {
    $admin = User::factory()->admin()->create();
    $post = Post::factory()->create();

    $this->actingAs($admin)->delete(route('admin.categories.destroy', $post->category))
        ->assertSessionHasErrors('category');

    expect(Category::find($post->category_id))->not->toBeNull();
});

test('the default categories exist after installing', function () {
    expect(Category::where('name', 'Algemeen')->value('admin_only'))->toBeFalse()
        ->and(Category::where('name', 'Intern')->value('admin_only'))->toBeTrue();
});
